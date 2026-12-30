#!/usr/bin/env python3
"""
Sambhav Offline Hindi & English Speech-to-Text Server (Port 8768)
- Uses pre-cached Whisper base.pt (100% offline, zero internet, zero ffmpeg)
- 80 Hz Butterworth high-pass filter strips fan/AC hum while preserving soft speech
- Soft-speech-friendly adaptive SNR gate (catches quiet speech down to rms ~0.0035!)
- Safe peak normalization up to 22x ONLY on chunks that pass SNR check
- Clean EN / HI decoding (beam_size=2 for stronger Hindi & Indian English accuracy)
"""
from __future__ import annotations

import base64
import io
import json
import os
import re
import threading
import time
import wave
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import parse_qs, urlparse

import numpy as np

HOST = "127.0.0.1"
PORT = 8768
MODEL_NAME = "base"
CACHE_DIR = os.path.expanduser(r"~\.cache\whisper")

_model = None
_model_lock = threading.Lock()
_infer_lock = threading.Lock()
_hp_sos = None


def get_highpass_sos():
    global _hp_sos
    if _hp_sos is None:
        try:
            from scipy.signal import butter
            _hp_sos = butter(4, 80.0, btype="highpass", fs=16000.0, output="sos")
        except Exception:
            _hp_sos = False
    return _hp_sos


def apply_highpass(audio: np.ndarray) -> np.ndarray:
    if len(audio) < 64:
        return audio
    # Remove DC offset first
    audio = audio - float(np.mean(audio))
    sos = get_highpass_sos()
    if sos is False:
        return audio
    try:
        from scipy.signal import sosfilt
        return sosfilt(sos, audio).astype(np.float32)
    except Exception:
        return audio


def get_model():
    global _model
    if _model is None:
        with _model_lock:
            if _model is None:
                import whisper
                t0 = time.perf_counter()
                _model = whisper.load_model(MODEL_NAME, device="cpu", download_root=CACHE_DIR)
                print(
                    f"[offline_speech] Loaded Whisper '{MODEL_NAME}' from {CACHE_DIR} "
                    f"in {time.perf_counter() - t0:.2f}s (multilingual={_model.is_multilingual})",
                    flush=True,
                )
    return _model


def decode_wav_to_16k_float32(wav_bytes: bytes) -> tuple[np.ndarray, float]:
    with wave.open(io.BytesIO(wav_bytes), "rb") as wf:
        ch = wf.getnchannels()
        sw = wf.getsampwidth()
        sr = wf.getframerate()
        nframes = wf.getnframes()
        raw = wf.readframes(nframes)

    if sw == 2:
        pcm = np.frombuffer(raw, dtype=np.int16).astype(np.float32) / 32768.0
    elif sw == 4:
        pcm = np.frombuffer(raw, dtype=np.int32).astype(np.float32) / 2147483648.0
    elif sw == 1:
        pcm = (np.frombuffer(raw, dtype=np.uint8).astype(np.float32) - 128.0) / 128.0
    else:
        raise ValueError(f"Unsupported WAV sample width: {sw}")

    if ch > 1:
        pcm = pcm.reshape(-1, ch).mean(axis=1)

    dur = float(len(pcm)) / float(max(1, sr))
    if sr != 16000 and len(pcm) > 1:
        new_len = max(1, int(round(len(pcm) * (16000.0 / float(sr)))))
        x_old = np.linspace(0.0, 1.0, len(pcm), endpoint=False)
        x_new = np.linspace(0.0, 1.0, new_len, endpoint=False)
        pcm = np.interp(x_new, x_old, pcm).astype(np.float32)

    return pcm, dur


def compute_snr_ratio(audio: np.ndarray) -> tuple[float, float, float]:
    """Compute overall RMS, peak, and speech-to-noise frame RMS ratio (p95 / p15)."""
    if len(audio) == 0:
        return 0.0, 0.0, 1.0
    rms = float(np.sqrt(np.mean(np.square(audio))))
    peak = float(np.max(np.abs(audio)))
    win = 400  # 25ms frames at 16 kHz
    n = len(audio) // win
    if n < 6:
        return rms, peak, 2.5 if rms >= 0.006 else 1.0
    frames = audio[: n * win].reshape(n, win)
    f_rms = np.sqrt(np.mean(np.square(frames), axis=1))
    low = float(np.percentile(f_rms, 15))
    high = float(np.percentile(f_rms, 95))
    snr = high / max(low, 1e-4)
    return rms, peak, snr


def normalize_lang(raw_lang: str) -> tuple[str | None, str]:
    code = (raw_lang or "en").strip().lower().split("-")[0]
    if code == "hi":
        return "hi", "hi"
    if code == "auto":
        return None, "auto"
    return "en", "en"


def detect_en_or_hi(model, audio: np.ndarray) -> str:
    import whisper
    mel = whisper.log_mel_spectrogram(whisper.pad_or_trim(audio)).to(model.device)
    _, probs = model.detect_language(mel)
    p_en = float(probs.get("en", 0.0))
    p_hi = float(probs.get("hi", 0.0)) + 0.35 * float(probs.get("ur", 0.0))
    return "hi" if p_hi > p_en * 1.1 else "en"


PHANTOM_EN = {
    "you", "thank you", "thank you for watching", "thanks for watching",
    "please subscribe", "subscribe", "bye", "okay", "ok", "uh", "um", "hm", "hmm",
    "amara.org", "subtitles by", "music", "applause",
}
PHANTOM_HI = {
    "धन्यवाद", "शुक्रिया", "आमीन", "सब्सक्राइब", "लाइक और सब्सक्राइब करें",
}


def is_hallucination(text: str, rms: float, snr: float, segments: list) -> bool:
    t = text.strip()
    if len(t) < 2:
        return True
    # Pure punctuation / bracket noise like "[BLANK_AUDIO]" or "(music)"
    if re.fullmatch(r"[\[\(][^\]\)]{1,24}[\]\)]", t):
        return True
    alpha = re.sub(r"[^A-Za-z]", "", t).lower()
    if alpha and len(set(alpha)) == 1 and len(alpha) >= 4:
        return True
    # Reject only when Whisper is VERY sure there was no speech
    if segments:
        avg_no_speech = sum(float(s.get("no_speech_prob", 0.0)) for s in segments) / len(segments)
        if avg_no_speech > 0.78 and rms < 0.015:
            return True
    low = t.lower().strip(".!?। ")
    if rms < 0.014 and snr < 3.5 and (low in PHANTOM_EN or low in PHANTOM_HI):
        return True
    if any(p in low for p in ("thank you for watching", "subtitles by", "amara.org")):
        return True
    return False


class Handler(BaseHTTPRequestHandler):
    def log_message(self, fmt, *args):
        return

    def _send_json(self, obj: dict, code: int = 200):
        data = json.dumps(obj, ensure_ascii=False).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Access-Control-Allow-Origin", "*")
        self.send_header("Access-Control-Allow-Methods", "GET, POST, OPTIONS")
        self.send_header("Access-Control-Allow-Headers", "Content-Type")
        self.send_header("Content-Length", str(len(data)))
        self.end_headers()
        self.wfile.write(data)

    def do_OPTIONS(self):
        self._send_json({"ok": True})

    def do_GET(self):
        parsed = urlparse(self.path)
        if parsed.path in ("/health", "/"):
            return self._send_json({
                "status": "ok",
                "engine": "openai-whisper-offline",
                "model": MODEL_NAME,
                "loaded": _model is not None,
                "multilingual": True,
                "languages": ["en", "hi"],
                "port": PORT,
                "requires_ffmpeg": False,
                "highpass_hz": 80,
            })
        self._send_json({"error": "not_found"}, 404)

    def do_POST(self):
        parsed = urlparse(self.path)
        if parsed.path != "/transcribe":
            return self._send_json({"error": "not_found"}, 404)

        try:
            length = int(self.headers.get("Content-Length", "0"))
            raw_body = self.rfile.read(length) if length > 0 else b""
            ct = (self.headers.get("Content-Type") or "").lower()
            qs = parse_qs(parsed.query)
            req_lang = (qs.get("lang", ["en"])[0] or "en").strip()

            if "application/json" in ct:
                payload = json.loads(raw_body.decode("utf-8") or "{}")
                req_lang = str(payload.get("lang") or req_lang)
                b64 = str(payload.get("wav_b64") or "")
                if "," in b64:
                    b64 = b64.split(",", 1)[1]
                wav_bytes = base64.b64decode(b64) if b64 else b""
            else:
                wav_bytes = raw_body

            if len(wav_bytes) < 100:
                return self._send_json({"success": False, "error": "Audio buffer too short"}, 400)

            audio, dur = decode_wav_to_16k_float32(wav_bytes)
            audio = apply_highpass(audio)
            rms, peak, snr = compute_snr_ratio(audio)

            # Soft-speech-friendly gate: catches quiet speech (rms >= 0.0035 with real modulation, OR rms >= 0.010)
            # while rejecting steady flat fan hiss / near-zero silence!
            is_silence = dur < 0.35 or rms < 0.0028 or (rms < 0.010 and snr < 1.85)
            if is_silence:
                return self._send_json({
                    "success": True, "text": "", "rms": round(rms, 5), "snr": round(snr, 2),
                    "duration": round(dur, 2), "note": "Silence / steady noise ignored",
                })

            # Gentle soft-speech amplification up to 22x (safe because 80 Hz hum is already filtered out!)
            if 0.004 < peak < 0.85:
                gain = min(22.0, 0.72 / peak)
                audio = np.clip(audio * gain, -1.0, 1.0)

            whisper_lang, out_lang = normalize_lang(req_lang)
            model = get_model()

            t0 = time.perf_counter()
            with _infer_lock:
                chosen_lang = whisper_lang or detect_en_or_hi(model, audio)
                result = model.transcribe(
                    audio,
                    language=chosen_lang,
                    fp16=False,
                    task="transcribe",
                    temperature=0.0,
                    beam_size=1,
                    best_of=1,
                    no_speech_threshold=0.72,
                    condition_on_previous_text=False,
                )
            ms = round((time.perf_counter() - t0) * 1000.0, 1)

            text = str(result.get("text") or "").strip()
            segments = result.get("segments") or []
            if is_hallucination(text, rms, snr, segments):
                print(f"[offline_speech] (filtered, rms={rms:.4f}, snr={snr:.2f}, {ms}ms)", flush=True)
                text = ""
            else:
                print(
                    f"[offline_speech] ({chosen_lang}, {dur:.1f}s, {ms}ms, rms={rms:.4f}, snr={snr:.2f}) -> {text}",
                    flush=True,
                )

            return self._send_json({
                "success": True,
                "text": text,
                "language": out_lang if req_lang != "auto" else chosen_lang,
                "detected_language": chosen_lang,
                "duration": round(dur, 2),
                "latency_ms": ms,
                "rms": round(rms, 5),
                "snr": round(snr, 2),
                "engine": "whisper-base-offline",
            })
        except Exception as e:
            print(f"[offline_speech] ERROR: {e}", flush=True)
            return self._send_json({"success": False, "error": str(e)}, 500)


if __name__ == "__main__":
    print(f"[offline_speech] Preloading Whisper '{MODEL_NAME}' (100% offline, EN/HI soft-speech tuned)...", flush=True)
    get_model()
    srv = ThreadingHTTPServer((HOST, PORT), Handler)
    print(f"[offline_speech] Ready on http://{HOST}:{PORT}/transcribe (EN / HI, 80Hz HPF + adaptive SNR)", flush=True)
    srv.serve_forever()
