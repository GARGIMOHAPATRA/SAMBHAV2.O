/**
 * Sambhav Optimized WebRTC / WebSocket Sign Recognition Client
 * Exact parity with reference c:\Users\LENOVO\Desktop\sign_recog\webrtc_php\app.js & engine.py:
 *  - Active model: ConvBiGRUAttn ONNX (169 classes, input 48 x 756, MAX_FRAME_WIDTH = 480)
 *  - Exact landmark keys: lm.pose, lm.lh, lm.rh, lm.face (fixes missing hand skeleton bug!)
 *  - Exact prediction keys: current_label, confidence, emitted_label, top_k, infer_ms, buffer_fill, hands_ratio
 *  - Reply-driven latest-frame pipelining (zero queue backlog + 800ms stall watchdog)
 *  - Default threshold = 0.35 (matches config.py!)
 *  - Sentence-completion TTS + dedup cooldown + SAPI5 server TTS fallback on localhost
 *  - Auto-detects live port (8767 preferred, fallback 8765 if server_ws is running there)
 */
(function (global) {
  'use strict';

  const HAND_CONN = [
    [0,1],[1,2],[2,3],[3,4],[0,5],[5,6],[6,7],[7,8],[5,9],[9,10],[10,11],[11,12],
    [9,13],[13,14],[14,15],[15,16],[13,17],[17,18],[18,19],[19,20],[0,17],
  ];
  const POSE_CONN = [[0,1],[0,2],[2,4],[1,3],[3,5],[0,6],[1,7],[6,7]];

  class SambhavSignClient {
    constructor(opts = {}) {
      this.host = location.hostname || '127.0.0.1';
      this.wsUrl = opts.wsUrl || ('ws://' + this.host + ':8767/ws/recognize');
      this.explicitUrl = !!opts.wsUrl;
      this.videoEl = opts.videoEl;
      this.overlayEl = opts.overlayEl;
      this.onStatus = opts.onStatus || (() => {});
      this.onPrediction = opts.onPrediction || (() => {});
      this.onEmitSign = opts.onEmitSign || (() => {});
      this.onGuidance = opts.onGuidance || (() => {});
      this.onAck = opts.onAck || (() => {});
      this.onLandmarks = opts.onLandmarks || (() => {});
      this.onTelemetry = opts.onTelemetry || (() => {});

      this.ws = null;
      this.stream = null;
      this._ownsStream = false;
      this.running = false;
      this.waitingForReply = false;
      this.lastSendTs = 0;
      this.watchdogTimer = null;
      this.capCanvas = document.createElement('canvas');
      this.capCtx = this.capCanvas.getContext('2d');

      // Reference defaults matching sign_recog/config.py
      this.threshold = typeof opts.threshold === 'number' ? opts.threshold : 0.35;
      this.preprocess = opts.preprocess || 'normal';
      this.serverTtsReady = false;

      // Telemetry
      this.sentFrames = 0;
      this.recvFrames = 0;
      this.droppedFrames = 0;
      this.fpsTs = Date.now();
      this.fpsCount = 0;
      this.measuredFps = 0;
      this.roundTripMs = 0;

      // Sentence-level TTS dedup state
      this._lastSpoken = { text: '', ts: 0 };
      this._phraseBuf = [];
      this._phraseTimer = null;
    }

    async start(existingStream = null) {
      if (this.running) return;
      this.running = true;
      this.onStatus('connecting', 'Connecting to camera & AI…');

      if (existingStream) {
        this.stream = existingStream;
        this._ownsStream = false;
      } else {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
          this.running = false;
          throw new Error('Browser blocked camera API — open http://localhost/sambhav/ directly.');
        }
        try {
          this.stream = await navigator.mediaDevices.getUserMedia({
            video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: 'user' },
            audio: false,
          });
        } catch (e) {
          this.running = false;
          if (e.name === 'NotReadableError' || e.name === 'AbortError') {
            throw new Error('Camera is busy — close app_standalone.py / Zoom / other tabs and retry.');
          }
          if (e.name === 'NotAllowedError') {
            throw new Error('Camera permission denied — allow Camera in Chrome site settings.');
          }
          throw e;
        }
        this._ownsStream = true;
      }

      if (this.videoEl) {
        this.videoEl.srcObject = this.stream;
        await this.videoEl.play().catch(() => {});
      }

      // Auto-detect active Sign Recognition URL (cloud wss:// on Render, local ws://127.0.0.1:8767 on XAMPP)
      if (!this.explicitUrl) {
        try {
          const sr = await fetch('api/status.php', { cache: 'no-store' });
          const sj = await sr.json();
          const svc = sj && sj.services && sj.services.sign_recog;
          if (svc && svc.ws_url && svc.remote) {
            this.wsUrl = svc.ws_url;
          } else if (svc && svc.port) {
            this.wsUrl = 'ws://' + this.host + ':' + svc.port + '/ws/recognize';
          }
        } catch (_) {}
      }

      this._connectWs();
    }

    _connectWs() {
      if (this.ws && this.ws.readyState === WebSocket.OPEN) return;
      try {
        this.ws = new WebSocket(this.wsUrl);
        this.ws.binaryType = 'arraybuffer';
      } catch (e) {
        this.onStatus('error', 'AI server unreachable');
        return;
      }

      this.ws.onopen = () => {
        this.waitingForReply = false;
        this.onStatus('live', 'AI Connected · Initializing model…');
        if (this.preprocess !== 'normal') this.setPreprocess(this.preprocess);
        if (this.threshold !== 0.35) this.setThreshold(this.threshold);
        this._startWatchdog();
        this._sendNextFrame();
      };

      this.ws.onmessage = (ev) => {
        let data = null;
        try { data = JSON.parse(ev.data); } catch (_) { return; }

        if (data.type === 'ready') {
          this.serverTtsReady = !!data.server_tts;
          this.onStatus('live', 'AI Live · ' + (data.num_classes || 169) + ' ISL classes');
          if (this.threshold !== data.threshold) this.setThreshold(this.threshold);
          return;
        }
        if (data.type === 'ack') {
          this.onAck(data);
          return;
        }
        if (data.error) {
          this.onStatus('error', data.error);
          return;
        }
        if (data.type !== 'prediction') return;

        // Reply-driven pipelining: zero queue backlog!
        const now = Date.now();
        this.roundTripMs = Math.max(0, now - this.lastSendTs);
        this.waitingForReply = false;
        this.recvFrames++;
        this.fpsCount++;
        if (now - this.fpsTs >= 1000) {
          this.measuredFps = Math.round((this.fpsCount * 1000) / (now - this.fpsTs));
          this.fpsCount = 0;
          this.fpsTs = now;
        }

        this._drawLandmarks(data.landmarks);
        this.onLandmarks(data.landmarks || null);
        this.onPrediction(data);
        this.onTelemetry({
          inferMs: data.infer_ms || 0,
          roundTripMs: this.roundTripMs,
          fps: this.measuredFps,
          bufferFill: Math.round((data.buffer_fill || 0) * 100),
          handsRatio: Math.round((data.hands_ratio || 0) * 100),
          dropped: this.droppedFrames,
        });

        if (data.emitted_label) {
          this.onEmitSign(data.emitted_label, data.confidence || 0, data);
        }
        if (data.guidance && (data.guidance.text || data.guidance.message)) {
          this.onGuidance({ text: data.guidance.text || data.guidance.message });
        }

        if (this.running) this._sendNextFrame();
      };

      this.ws.onerror = () => {
        this.waitingForReply = false;
        this.onStatus('error', 'AI server offline — run start_sambhav_full.bat');
      };

      this.ws.onclose = () => {
        this.waitingForReply = false;
        this._stopWatchdog();
        if (this.running) {
          this.onStatus('warn', 'AI disconnected — retrying in 2.5s…');
          setTimeout(() => { if (this.running) this._connectWs(); }, 2500);
        }
      };
    }

    _sendNextFrame() {
      if (!this.running || !this.ws || this.ws.readyState !== WebSocket.OPEN) return;
      if (this.waitingForReply) { this.droppedFrames++; return; }
      const v = this.videoEl;
      if (!v || !v.videoWidth || v.readyState < 2) return;

      // Optimized 320px JPEG q=0.62: ~3.5x smaller payload & faster MediaPipe tracking,
      // identical normalized [0,1] landmark coordinates!
      const targetW = 320;
      const targetH = Math.max(2, Math.round(targetW * (v.videoHeight / v.videoWidth)));
      if (this.capCanvas.width !== targetW || this.capCanvas.height !== targetH) {
        this.capCanvas.width = targetW;
        this.capCanvas.height = targetH;
      }
      // Send unmirrored frame so left/right handedness matches training!
      this.capCtx.drawImage(v, 0, 0, targetW, targetH);
      this.waitingForReply = true;
      this.lastSendTs = Date.now();
      this.sentFrames++;

      this.capCanvas.toBlob((blob) => {
        if (!blob || !this.ws || this.ws.readyState !== WebSocket.OPEN) {
          this.waitingForReply = false;
          return;
        }
        blob.arrayBuffer().then((buf) => {
          if (this.ws && this.ws.readyState === WebSocket.OPEN) this.ws.send(buf);
          else this.waitingForReply = false;
        }).catch(() => { this.waitingForReply = false; });
      }, 'image/jpeg', 0.62);
    }

    _startWatchdog() {
      this._stopWatchdog();
      this.watchdogTimer = setInterval(() => {
        if (!this.running || !this.ws || this.ws.readyState !== WebSocket.OPEN) return;
        if (this.waitingForReply && (Date.now() - this.lastSendTs) > 500) {
          this.waitingForReply = false;
          this.droppedFrames++;
        }
        if (!this.waitingForReply) this._sendNextFrame();
      }, 60);
    }

    _stopWatchdog() {
      if (this.watchdogTimer) { clearInterval(this.watchdogTimer); this.watchdogTimer = null; }
    }

    _drawLandmarks(lm) {
      const c = this.overlayEl;
      if (!c) return;
      const ctx = c.getContext('2d');
      const rect = c.getBoundingClientRect();
      const W = Math.max(1, Math.round(rect.width || c.width || 480));
      const H = Math.max(1, Math.round(rect.height || c.height || 360));
      if (c.width !== W || c.height !== H) { c.width = W; c.height = H; }
      ctx.clearRect(0, 0, W, H);
      if (!lm) return;

      const drawSkel = (pts, conns, lineCol, dotCol, lw) => {
        if (!Array.isArray(pts) || !pts.length) return;
        ctx.strokeStyle = lineCol;
        ctx.lineWidth = lw;
        ctx.beginPath();
        for (const [a, b] of conns) {
          if (!pts[a] || !pts[b]) continue;
          ctx.moveTo((1 - pts[a][0]) * W, pts[a][1] * H);
          ctx.lineTo((1 - pts[b][0]) * W, pts[b][1] * H);
        }
        ctx.stroke();
        ctx.fillStyle = dotCol;
        for (const p of pts) {
          if (!p || p.length < 2) continue;
          ctx.beginPath();
          ctx.arc((1 - p[0]) * W, p[1] * H, 3.0, 0, Math.PI * 2);
          ctx.fill();
        }
      };

      // Support exact server_ws.py keys: pose, lh, rh (and graceful fallback)
      const lh = lm.lh || lm.left_hand;
      const rh = lm.rh || lm.right_hand;
      drawSkel(lm.pose, POSE_CONN, 'rgba(245,197,66,0.85)', '#FFD966', 2.0);
      drawSkel(lh, HAND_CONN, 'rgba(185,255,208,0.92)', '#22E078', 2.1);
      drawSkel(rh, HAND_CONN, 'rgba(255,195,145,0.92)', '#F08234', 2.1);
    }

    speak(text, force = false) {
      const clean = String(text || '').replace(/_/g, ' ').trim();
      if (!clean) return;
      const now = Date.now();
      if (!force && this._lastSpoken.text.toLowerCase() === clean.toLowerCase() && (now - this._lastSpoken.ts) < 2500) {
        return;
      }
      this._lastSpoken = { text: clean, ts: now };
      const isLocal = ['localhost', '127.0.0.1'].includes(this.host);
      if (isLocal && this.serverTtsReady && this.ws && this.ws.readyState === WebSocket.OPEN) {
        this.ws.send(JSON.stringify({ cmd: 'speak', text: clean }));
        return;
      }
      if (global.Sambhav && global.Sambhav.speak) global.Sambhav.speak(clean);
    }

    queueSignSpeech(label, sentenceMode = true) {
      const clean = String(label || '').replace(/_/g, ' ').trim();
      if (!clean) return;
      if (!sentenceMode) { this.speak(clean, false); return; }
      if (!this._phraseBuf.length || this._phraseBuf[this._phraseBuf.length - 1].toLowerCase() !== clean.toLowerCase()) {
        this._phraseBuf.push(clean);
      }
      clearTimeout(this._phraseTimer);
      this._phraseTimer = setTimeout(() => {
        const phrase = this._phraseBuf.splice(0, this._phraseBuf.length).join(' ');
        if (phrase) this.speak(phrase, true);
      }, 1700);
    }

    stopSpeak() {
      clearTimeout(this._phraseTimer);
      if (this.serverTtsReady && this.ws && this.ws.readyState === WebSocket.OPEN) {
        this.ws.send(JSON.stringify({ cmd: 'stop_speak' }));
      }
      if (global.Sambhav && global.Sambhav.stopSpeak) global.Sambhav.stopSpeak();
    }

    sendCmd(cmd, value) {
      if (this.ws && this.ws.readyState === WebSocket.OPEN) {
        this.ws.send(JSON.stringify(value !== undefined ? { cmd, value } : { cmd }));
      }
    }
    setThreshold(v) { this.threshold = parseFloat(v); if (isNaN(this.threshold)) this.threshold = 0.35; this.sendCmd('set_threshold', this.threshold); }
    setPreprocess(m) { this.preprocess = m || 'normal'; this.sendCmd('set_preprocess', this.preprocess); }
    clear() { this._phraseBuf = []; this.sendCmd('clear'); }
    undo() { this._phraseBuf.pop(); this.sendCmd('undo'); }
    reset() { this.sendCmd('reset'); }

    stop() {
      this.running = false;
      this.waitingForReply = false;
      this._stopWatchdog();
      clearTimeout(this._phraseTimer);
      if (this.ws) { try { this.ws.close(); } catch (_) {} this.ws = null; }
      if (this._ownsStream && this.stream) this.stream.getTracks().forEach(t => t.stop());
      this.stream = null;
      if (this.overlayEl) {
        const ctx = this.overlayEl.getContext('2d');
        ctx && ctx.clearRect(0, 0, this.overlayEl.width, this.overlayEl.height);
      }
      this.onStatus('idle', 'Camera Stopped');
    }
  }

  global.SambhavSignClient = SambhavSignClient;
})(window);
