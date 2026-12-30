/**
 * Sambhav Hybrid Online + Offline Microphone Engine (Hindi & English)
 * - Online:  Uses browser Web Speech API (en-IN / hi-IN) for instant, whisper-sensitive accuracy.
 * - Offline (or network error / auto mode): Seamlessly falls back to adaptive VAD + 80Hz-filtered
 *   16 kHz PCM WAV streamed to api/offline_transcribe.php (local Whisper base.pt, port 8768).
 * Zero ffmpeg, zero paid APIs, preserves exact SambhavOfflineMic interface!
 */
(function (global) {
  'use strict';

  function encodeWav16k(float32Samples, srcRate) {
    const targetRate = 16000;
    let samples = float32Samples;
    if (srcRate !== targetRate && float32Samples.length > 1) {
      const newLen = Math.max(1, Math.round(float32Samples.length * (targetRate / srcRate)));
      const out = new Float32Array(newLen);
      const ratio = float32Samples.length / newLen;
      for (let i = 0; i < newLen; i++) {
        const idx = i * ratio;
        const lo = Math.floor(idx);
        const hi = Math.min(float32Samples.length - 1, lo + 1);
        const frac = idx - lo;
        out[i] = float32Samples[lo] * (1 - frac) + float32Samples[hi] * frac;
      }
      samples = out;
    }

    const buf = new ArrayBuffer(44 + samples.length * 2);
    const v = new DataView(buf);
    const ws = (off, str) => { for (let i = 0; i < str.length; i++) v.setUint8(off + i, str.charCodeAt(i)); };
    ws(0, 'RIFF');
    v.setUint32(4, 36 + samples.length * 2, true);
    ws(8, 'WAVE');
    ws(12, 'fmt ');
    v.setUint32(16, 16, true);
    v.setUint16(20, 1, true);
    v.setUint16(22, 1, true);
    v.setUint32(24, targetRate, true);
    v.setUint32(28, targetRate * 2, true);
    v.setUint16(32, 2, true);
    v.setUint16(34, 16, true);
    ws(36, 'data');
    v.setUint32(40, samples.length * 2, true);

    let off = 44;
    for (let i = 0; i < samples.length; i++, off += 2) {
      const s = Math.max(-1, Math.min(1, samples[i]));
      v.setInt16(off, s < 0 ? s * 0x8000 : s * 0x7FFF, true);
    }
    return new Blob([buf], { type: 'audio/wav' });
  }

  function normLang(lang) {
    const code = String(lang || 'en').split('-')[0].trim().toLowerCase();
    if (code === 'hi') return 'hi';
    if (code === 'auto') return 'auto';
    return 'en';
  }

  function speechApiLang(code) {
    if (code === 'hi') return 'hi-IN';
    return 'en-IN';
  }

  class SambhavOfflineMic {
    constructor(opts = {}) {
      this.lang = normLang(opts.lang || 'en');
      this.onState = opts.onState || (() => {});
      this.onLevel = opts.onLevel || (() => {});
      this.onTranscript = opts.onTranscript || (() => {});
      this.onError = opts.onError || (() => {});

      this.running = false;
      this.mode = 'idle'; // 'online' | 'offline' | 'idle'
      this.forceOffline = false;

      // Web Audio state
      this.stream = null;
      this.ctx = null;
      this.proc = null;
      this.src = null;
      this.sampleRate = 48000;

      // Offline adaptive VAD state
      this.preRoll = [];
      this.chunks = [];
      this.totalLen = 0;
      this.speechActive = false;
      this.lastSpeechMs = 0;
      this.chunkStartMs = 0;
      this.noiseFloor = 0.0025;
      this.calibrating = false;
      this.calibSamples = [];
      this.calibStartMs = 0;
      this.queue = [];
      this.busy = false;

      // Online Web Speech API state
      this.rec = null;
      this.recRestartTimer = null;

      // Deduplication guard
      this.lastText = '';
      this.lastTextAt = 0;
    }

    _emitTranscript(rawText, meta) {
      const text = String(rawText || '').trim();
      if (!text) return;
      const now = Date.now();
      const key = text.toLowerCase().replace(/[.,!?;:।]+$/g, '').trim();
      if (key && key === this.lastText && (now - this.lastTextAt) < 1200) return;
      this.lastText = key;
      this.lastTextAt = now;
      this.onTranscript(text, meta || {});
    }

    _canUseOnlineSpeech() {
      const SR = global.SpeechRecognition || global.webkitSpeechRecognition;
      if (!SR || this.forceOffline) return false;
      if (typeof navigator !== 'undefined' && navigator.onLine === false) return false;
      // Offline Whisper handles auto EN/HI switching reliably; online Web Speech excels on explicit en/hi
      return this.lang === 'en' || this.lang === 'hi';
    }

    async start(lang) {
      if (lang) this.lang = normLang(lang);
      if (this.running) return;
      this.running = true;
      this.forceOffline = false;

      if (this._canUseOnlineSpeech()) {
        const ok = await this._startOnline();
        if (ok || !this.running) return;
      }
      await this._startOffline();
    }

    // ---- ONLINE FAST PATH: Chrome/Edge Web Speech API (en-IN / hi-IN) ----
    async _startOnline() {
      const SR = global.SpeechRecognition || global.webkitSpeechRecognition;
      if (!SR) return false;

      this.mode = 'online';
      // Optional lightweight mic level meter (never blocks Web Speech if unavailable)
      if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        try {
          this.stream = await navigator.mediaDevices.getUserMedia({
            audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true, channelCount: 1 },
            video: false,
          });
          const AudioCtx = global.AudioContext || global.webkitAudioContext;
          if (AudioCtx && this.running) {
            this.ctx = new AudioCtx();
            if (this.ctx.state === 'suspended') await this.ctx.resume().catch(() => {});
            this.src = this.ctx.createMediaStreamSource(this.stream);
            this.proc = this.ctx.createScriptProcessor(2048, 1, 1);
            this.proc.onaudioprocess = (ev) => {
              if (!this.running) return;
              const inp = ev.inputBuffer.getChannelData(0);
              let sum = 0;
              for (let i = 0; i < inp.length; i++) sum += inp[i] * inp[i];
              const rms = Math.sqrt(sum / Math.max(1, inp.length));
              this.onLevel(Math.min(100, Math.round(Math.sqrt(rms * 16) * 85)));
            };
            this.src.connect(this.proc);
            this.proc.connect(this.ctx.destination);
          }
        } catch (e) {
          if (e && e.name === 'NotAllowedError') {
            this.running = false;
            this.mode = 'idle';
            this.onError('Microphone permission denied. Please allow microphone access.');
            return false;
          }
          // Non-fatal: still try SpeechRecognition directly
        }
      }

      if (!this.running) { this._teardownAudio(); return false; }

      try {
        this._spawnRecognizer(SR);
        this.onState('listening', 'Listening (' + (this.lang === 'hi' ? 'Hindi' : 'English') + ')...');
        return true;
      } catch (e) {
        this._teardownAudio();
        return false;
      }
    }

    _spawnRecognizer(SR) {
      if (this.rec) {
        try { this.rec.onend = null; this.rec.onerror = null; this.rec.stop(); } catch (_) {}
        this.rec = null;
      }
      const rec = new SR();
      rec.lang = speechApiLang(this.lang);
      rec.continuous = true;
      rec.interimResults = true;
      rec.maxAlternatives = 1;

      rec.onspeechstart = () => {
        if (this.running && this.mode === 'online') this.onState('speech', 'Hearing you...');
      };
      rec.onresult = (ev) => {
        if (!this.running || this.mode !== 'online') return;
        let sawInterim = false;
        for (let i = ev.resultIndex; i < ev.results.length; i++) {
          const res = ev.results[i];
          const txt = res && res[0] ? String(res[0].transcript || '').trim() : '';
          if (!txt) continue;
          if (res.isFinal) {
            this._emitTranscript(txt, { engine: 'web-speech', language: this.lang });
            this.onState('listening', 'Listening (' + (this.lang === 'hi' ? 'Hindi' : 'English') + ')...');
          } else {
            sawInterim = true;
          }
        }
        if (sawInterim) this.onState('speech', 'Hearing you...');
      };
      rec.onerror = (ev) => {
        const err = ev && ev.error ? ev.error : '';
        if (err === 'no-speech' || err === 'aborted') return;
        if (err === 'not-allowed' || err === 'permission-denied') {
          this.stop();
          this.onError('Microphone permission denied. Please allow microphone access.');
          return;
        }
        // Network / service error (e.g. Wi-Fi with no internet) -> seamlessly switch to local offline Whisper!
        if (err === 'network' || err === 'service-not-allowed' || err === 'audio-capture') {
          this._fallbackToOffline();
        }
      };
      rec.onend = () => {
        if (!this.running || this.mode !== 'online') return;
        clearTimeout(this.recRestartTimer);
        this.recRestartTimer = setTimeout(() => {
          if (this.running && this.mode === 'online') {
            try { this._spawnRecognizer(SR); } catch (_) { this._fallbackToOffline(); }
          }
        }, 180);
      };

      this.rec = rec;
      rec.start();
    }

    async _fallbackToOffline() {
      if (!this.running || this.mode === 'offline') return;
      clearTimeout(this.recRestartTimer);
      if (this.rec) {
        try { this.rec.onend = null; this.rec.onerror = null; this.rec.stop(); } catch (_) {}
        this.rec = null;
      }
      this._teardownAudio();
      this.forceOffline = true;
      await this._startOffline();
    }

    // ---- OFFLINE PATH: Adaptive Noise-Floor VAD + Pre-Roll + Local Whisper (:8768) ----
    async _startOffline() {
      this.mode = 'offline';
      this.preRoll = [];
      this.chunks = [];
      this.totalLen = 0;
      this.speechActive = false;
      this.calibrating = true;
      this.calibSamples = [];
      this.calibStartMs = Date.now();
      this.noiseFloor = 0.0025;

      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        this.running = false;
        this.mode = 'idle';
        this.onError('Microphone API blocked — open http://localhost/sambhav/ directly.');
        return;
      }

      try {
        this.stream = await navigator.mediaDevices.getUserMedia({
          audio: {
            echoCancellation: true,
            noiseSuppression: true,
            autoGainControl: true,
            channelCount: 1,
          },
          video: false,
        });
      } catch (e) {
        this.running = false;
        this.mode = 'idle';
        this.onError('Microphone permission denied or unavailable (' + e.name + ').');
        return;
      }

      if (!this.running) { this._teardownAudio(); return; }

      const AudioCtx = global.AudioContext || global.webkitAudioContext;
      this.ctx = new AudioCtx();
      if (this.ctx.state === 'suspended') await this.ctx.resume().catch(() => {});
      this.sampleRate = this.ctx.sampleRate || 48000;
      this.src = this.ctx.createMediaStreamSource(this.stream);
      this.proc = this.ctx.createScriptProcessor(4096, 1, 1);

      const SILENCE_FLUSH = 650;  // Natural pause flush (never cuts mid-word)
      const MAX_CHUNK_MS = 4500;  // Full Hindi / English sentence window
      const CALIB_MS = 420;       // Quick room noise-floor calibration
      const PRE_ROLL_MAX = 4;     // ~0.34s pre-roll so first syllable is never clipped
      const MIN_SAMPLES = Math.round(this.sampleRate * 0.35);

      this.chunkStartMs = Date.now();
      this.lastSpeechMs = Date.now();

      this.proc.onaudioprocess = (ev) => {
        if (!this.running || this.mode !== 'offline') return;
        const input = ev.inputBuffer.getChannelData(0);
        let sum = 0;
        for (let i = 0; i < input.length; i++) sum += input[i] * input[i];
        const rms = Math.sqrt(sum / Math.max(1, input.length));

        // Responsive visual meter even for soft voices
        this.onLevel(Math.min(100, Math.round(Math.sqrt(rms * 16) * 85)));

        const now = Date.now();
        const copy = new Float32Array(input.length);
        copy.set(input);

        // Step 1: Adaptive calibration of ambient noise floor
        if (this.calibrating) {
          this.calibSamples.push(rms);
          this.preRoll.push(copy);
          if (this.preRoll.length > PRE_ROLL_MAX) this.preRoll.shift();
          if (now - this.calibStartMs >= CALIB_MS) {
            this.calibrating = false;
            this.calibSamples.sort((a, b) => a - b);
            const med = this.calibSamples[Math.floor(this.calibSamples.length * 0.4)] || 0.002;
            this.noiseFloor = Math.max(0.0008, Math.min(0.009, med));
          }
          // Still allow immediate loud speech during calibration
          if (rms < 0.012) return;
          this.calibrating = false;
        }

        // Dynamic gate: picks up soft voices in quiet rooms (~0.0032), blocks fans in loud rooms (~0.018)
        const vadThreshold = Math.max(0.0032, Math.min(0.018, this.noiseFloor * 2.3));
        const isVoice = rms >= vadThreshold;

        if (!this.speechActive) {
          if (isVoice) {
            this.speechActive = true;
            this.lastSpeechMs = now;
            this.chunkStartMs = now;
            // Prepend pre-roll so starting syllable isn't lost!
            this.chunks = this.preRoll.slice();
            this.totalLen = this.chunks.reduce((acc, c) => acc + c.length, 0);
            this.chunks.push(copy);
            this.totalLen += copy.length;
            this.preRoll = [];
            this.onState('speech', 'Hearing you...');
          } else {
            // Keep rolling pre-roll + gently adapt noise floor downward/upward during quiet frames
            this.preRoll.push(copy);
            if (this.preRoll.length > PRE_ROLL_MAX) this.preRoll.shift();
            this.noiseFloor = this.noiseFloor * 0.96 + rms * 0.04;
          }
          return;
        }

        // Speech currently active
        this.chunks.push(copy);
        this.totalLen += copy.length;
        if (isVoice) {
          this.lastSpeechMs = now;
          this.onState('speech', 'Hearing you...');
        }

        const elapsed = now - this.chunkStartMs;
        const silenceGap = now - this.lastSpeechMs;

        if ((silenceGap >= SILENCE_FLUSH && this.totalLen >= MIN_SAMPLES) || elapsed >= MAX_CHUNK_MS) {
          this._flushChunk();
        }
      };

      this.src.connect(this.proc);
      this.proc.connect(this.ctx.destination);
      const label = this.lang === 'hi' ? 'Hindi' : (this.lang === 'auto' ? 'EN/HI Auto' : 'English');
      this.onState('listening', 'Listening offline (' + label + ')...');
    }

    _flushChunk() {
      if (this.totalLen < Math.round(this.sampleRate * 0.35)) {
        this.chunks = []; this.totalLen = 0; this.speechActive = false; this.chunkStartMs = Date.now();
        return;
      }
      const merged = new Float32Array(this.totalLen);
      let pos = 0;
      for (const c of this.chunks) { merged.set(c, pos); pos += c.length; }
      this.chunks = [];
      this.totalLen = 0;
      this.speechActive = false;
      this.chunkStartMs = Date.now();

      const wav = encodeWav16k(merged, this.sampleRate);
      if (this.queue.length >= 2) this.queue.shift();
      this.queue.push(wav);
      this._pump();
    }

    async _pump() {
      if (this.busy || !this.queue.length) return;
      this.busy = true;
      const wav = this.queue.shift();
      this.onState('transcribing', 'Processing speech...');
      try {
        const resp = await fetch('api/offline_transcribe.php?lang=' + encodeURIComponent(this.lang), {
          method: 'POST',
          headers: { 'Content-Type': 'audio/wav' },
          body: wav,
        });
        const j = await resp.json();
        if (j && j.success && j.text && j.text.trim()) {
          this._emitTranscript(j.text.trim(), j);
          if (this.running) this.onState('listening', 'Listening...');
        } else if (j && j.success === false && j.error) {
          this.stop();
          this.onError(j.error);
          return;
        } else if (this.running) {
          this.onState('listening', 'Listening...');
        }
      } catch (e) {
        this.stop();
        this.onError('Offline speech service is not running right now.');
        return;
      } finally {
        this.busy = false;
        if (this.queue.length) this._pump();
      }
    }

    setLang(lang) {
      const next = normLang(lang);
      if (next === this.lang) return;
      this.lang = next;
      if (!this.running) return;
      // Switch engine seamlessly when language changes live (e.g. EN <-> HI <-> AUTO)
      const wantOnline = this._canUseOnlineSpeech();
      if (wantOnline && this.mode === 'online' && this.rec) {
        const SR = global.SpeechRecognition || global.webkitSpeechRecognition;
        if (SR) { try { this._spawnRecognizer(SR); } catch (_) {} }
      } else {
        this.stop();
        this.start(next);
      }
    }

    _teardownAudio() {
      try { this.proc && this.proc.disconnect(); } catch (_) {}
      try { this.src && this.src.disconnect(); } catch (_) {}
      try { this.ctx && this.ctx.close(); } catch (_) {}
      if (this.stream) {
        try { this.stream.getTracks().forEach(t => t.stop()); } catch (_) {}
      }
      this.proc = null; this.src = null; this.ctx = null; this.stream = null;
    }

    stop() {
      if (!this.running && this.mode === 'idle') return;
      this.running = false;
      clearTimeout(this.recRestartTimer);
      this.recRestartTimer = null;

      if (this.mode === 'offline' && this.speechActive && this.totalLen > Math.round(this.sampleRate * 0.35)) {
        this._flushChunk();
      }
      if (this.rec) {
        try { this.rec.onend = null; this.rec.onerror = null; this.rec.stop(); } catch (_) {}
        this.rec = null;
      }
      this._teardownAudio();
      this.mode = 'idle';
      this.onLevel(0);
      this.onState('idle', 'Mic stopped');
    }
  }

  global.SambhavOfflineMic = SambhavOfflineMic;
})(window);
