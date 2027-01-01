<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/icons.php';
$room = preg_replace('/[^A-Z0-9\-]/', '', strtoupper($_GET['room'] ?? 'SMB101'));
if ($room === '') $room = 'SMB101';
$role = ($_GET['role'] ?? 'deaf') === 'normal' ? 'normal' : 'deaf';
$u = current_user();
$myName = $u['full_name'] ?? 'You';
$pageTitle = "Video Call · {$room}";
require_once __DIR__ . '/includes/head.php';
?>
<style>
  body { background: #070B14 !important; color: #F1F5F9 !important; overflow: hidden; }
  .vc-page { display: flex; flex-direction: column; height: 100vh; width: 100vw; padding: 14px 20px 16px; gap: 12px; }
  .vc-header { display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-shrink: 0; flex-wrap: wrap; }
  .vc-title { font-size: 1.32rem; font-weight: 800; letter-spacing: -0.02em; margin: 0; color: #F8FAFC; }
  .vc-room-pill {
    display: inline-flex; align-items: center; gap: 9px; padding: 7px 14px; border-radius: 999px;
    background: #101726; border: 1px solid rgba(255,255,255,0.1);
    font-size: 0.7rem; font-weight: 700; color: #94A3B8; letter-spacing: 0.08em;
  }
  .vc-room-pill code { font-family: var(--font-mono); font-size: 0.86rem; color: #2DD4BF; font-weight: 800; }

  .vc-main { flex: 1; min-height: 0; display: grid; grid-template-columns: 1.76fr 0.76fr; gap: 14px; }
  .vc-panel {
    background: #0D1422; border: 1px solid rgba(255,255,255,0.08); border-radius: 22px;
    padding: 14px 16px; display: flex; flex-direction: column; min-height: 0; gap: 12px;
  }
  .vc-panel-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-shrink: 0; }
  .vc-panel-head h2 { margin: 0; font-size: 0.98rem; font-weight: 750; color: #F8FAFC; }

  /* Deaf: LARGE White-BG Avatar + LARGE Remote Caller + Smaller Self PiP */
  .vc-stage-deaf { flex: 1; min-height: 0; display: grid; grid-template-columns: 1.26fr 1fr; gap: 14px; }
  /* Normal: LARGE Remote Deaf Caller + Medium White-BG Avatar Mirror + Smaller Self PiP */
  .vc-stage-normal { flex: 1; min-height: 0; display: grid; grid-template-columns: 1.22fr 0.88fr; gap: 14px; }

  .vc-tile {
    position: relative; border-radius: 18px; overflow: hidden;
    background: #080C15; border: 1px solid rgba(255,255,255,0.09);
    display: flex; align-items: center; justify-content: center; min-height: 0;
  }
  .vc-tile.avatar-white {
    background: #F8FAFC; border: 1.5px solid rgba(45,212,191,0.45);
    box-shadow: 0 10px 30px rgba(0,0,0,0.35);
  }
  .vc-tile video { width: 100%; height: 100%; object-fit: cover; }
  .vc-tile iframe { width: 100%; height: 100%; border: 0; display: block; background: #F8FAFC; }

  .vc-pip {
    position: absolute; bottom: 12px; right: 12px; z-index: 12;
    width: 172px; height: 120px; border-radius: 14px; overflow: hidden;
    background: #0B101C; border: 2px solid rgba(45,212,191,0.58);
    box-shadow: 0 12px 32px rgba(0,0,0,0.65);
  }
  .vc-pip video { width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1); }
  .vc-pip canvas { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
  .vc-pip-label {
    position: absolute; bottom: 5px; left: 5px; z-index: 4;
    padding: 2px 8px; border-radius: 999px; font-size: 0.64rem; font-weight: 700;
    background: rgba(6,10,18,0.84); color: #F1F5F9; display: inline-flex; align-items: center; gap: 5px;
  }
  .vc-mini-dots { display: inline-flex; gap: 3px; }
  .vc-mini-dots i { width: 5px; height: 5px; border-radius: 50%; background: #475569; display: block; }
  .vc-mini-dots i.on { background: #34D399; }

  .vc-badge-tl {
    position: absolute; top: 10px; left: 10px; z-index: 6;
    padding: 4px 11px; border-radius: 999px; font-size: 0.7rem; font-weight: 700;
    background: rgba(15,23,42,0.82); color: #F8FAFC; backdrop-filter: blur(8px);
  }
  .vc-badge-bl {
    position: absolute; bottom: 12px; left: 12px; z-index: 6;
    padding: 4px 12px; border-radius: 999px; font-size: 0.72rem; font-weight: 700;
    background: rgba(10,15,28,0.84); color: #F1F5F9; border: 1px solid rgba(255,255,255,0.12);
  }

  .vc-caption-box {
    padding: 11px 16px; border-radius: 14px; background: #070B14;
    border: 1px solid rgba(255,255,255,0.09); flex-shrink: 0;
  }
  .vc-caption-meta { display: flex; justify-content: space-between; align-items: center; gap: 10px; font-size: 0.68rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; margin-bottom: 4px; }
  .vc-caption-text { font-size: 0.95rem; font-weight: 600; color: #F8FAFC; min-height: 22px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
  .vc-verify-badge { font-size: 0.68rem; font-weight: 700; padding: 3px 10px; border-radius: 999px; white-space: nowrap; flex-shrink: 0; }
  .vc-verify-badge.sent { background: rgba(251,191,36,0.14); color: #FCD34D; border: 1px solid rgba(251,191,36,0.3); }
  .vc-verify-badge.ack { background: rgba(52,211,153,0.14); color: #6EE7B7; border: 1px solid rgba(52,211,153,0.34); }
  .vc-verify-badge.idle { background: rgba(255,255,255,0.06); color: #94A3B8; border: 1px solid rgba(255,255,255,0.1); }

  /* Sleek Google Meet Control Bar */
  .vc-controls {
    display: flex; align-items: center; justify-content: center; gap: 10px; flex-shrink: 0;
    padding: 4px 0 0;
  }
  .vc-ctrl-btn {
    width: 44px; height: 44px; border-radius: 50%;
    background: #172033; border: 1px solid rgba(255,255,255,0.12); color: #F1F5F9;
    display: grid; place-items: center; cursor: pointer;
    transition: transform 0.16s ease, background 0.2s ease, border-color 0.2s ease;
  }
  .vc-ctrl-btn:hover { background: #222F4A; border-color: rgba(45,212,191,0.5); transform: translateY(-1px); }
  .vc-ctrl-btn.active { background: rgba(45,212,191,0.2); border-color: #2DD4BF; color: #2DD4BF; }
  .vc-ctrl-btn.off { background: rgba(239,68,68,0.22); border-color: #F87171; color: #FCA5A5; }
  .vc-leave-btn {
    height: 44px; padding: 0 20px; border-radius: 999px; border: 1px solid rgba(239,68,68,0.5);
    background: linear-gradient(135deg, #DC2626, #B91C1C); color: #FFFFFF;
    font-weight: 700; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 8px;
    cursor: pointer; box-shadow: 0 6px 18px rgba(220,38,38,0.35); transition: all 0.18s ease;
  }
  .vc-leave-btn:hover { background: linear-gradient(135deg, #EF4444, #DC2626); transform: translateY(-1px); }

  .vc-tx-list { flex: 1; min-height: 0; overflow-y: auto; display: flex; flex-direction: column; gap: 9px; padding-right: 4px; }
  .vc-msg { padding: 10px 13px; border-radius: 13px; font-size: 0.85rem; line-height: 1.45; max-width: 94%; }
  .vc-msg.peer { align-self: flex-start; background: rgba(20,184,166,0.1); border: 1px solid rgba(45,212,191,0.24); }
  .vc-msg.mine { align-self: flex-end; background: rgba(124,58,237,0.14); border: 1px solid rgba(167,139,250,0.26); }
  .vc-msg-tag { font-size: 0.64rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; margin-bottom: 3px; display: flex; justify-content: space-between; gap: 8px; }
  .vc-msg.peer .vc-msg-tag { color: #2DD4BF; }
  .vc-msg.mine .vc-msg-tag { color: #A78BFA; }
  .vc-ack-mark { color: #6EE7B7; font-size: 0.63rem; }

  .vc-send-row { display: flex; gap: 8px; align-items: center; flex-shrink: 0; }
  .vc-send-row input { flex: 1; padding: 10px 15px; border-radius: 999px; background: #070B14; border: 1px solid rgba(255,255,255,0.12); color: #F8FAFC; outline: none; font-size: 0.86rem; }
  .vc-send-row input:focus { border-color: #2DD4BF; }
  .vc-send-btn { width: 40px; height: 40px; border-radius: 50%; border: 0; flex-shrink: 0; background: #2DD4BF; color: #05221E; display: grid; place-items: center; cursor: pointer; }

  @media (max-width: 1040px) {
    body { overflow: auto; }
    .vc-page { height: auto; min-height: 100vh; }
    .vc-main, .vc-stage-deaf, .vc-stage-normal { grid-template-columns: 1fr; }
    .vc-tile { min-height: 300px; }
    .vc-pip { width: 132px; height: 94px; }
  }
</style>

<div class="vc-page">
  <header class="vc-header">
    <div style="display:flex;align-items:center;gap:14px">
      <h1 class="vc-title">Video Call Room</h1>
      <span style="font-size:0.78rem;color:#94A3B8" id="peerCountLabel">Waiting for participant · <span id="liveClock"></span></span>
    </div>
    <div style="display:flex;align-items:center;gap:9px;flex-wrap:wrap">
      <div class="vc-room-pill"><span>ROOM</span><code><?php echo e($room); ?></code></div>
      <button type="button" class="btn btn-sm btn-outline" id="copyCodeBtn"><?php echo ic('copy', 14); ?> Copy</button>
      <a href="<?php echo e(app_url('connect.php')); ?>" class="btn btn-sm btn-outline">← Lobby</a>
    </div>
  </header>

  <div class="vc-main">
    <section class="vc-panel">
      <?php if ($role === 'deaf'): ?>
        <!-- DEAF: Large White-BG Avatar + Large Remote Caller + Smaller Local Face PiP -->
        <div class="vc-stage-deaf">
          <div class="vc-tile" style="border-color:rgba(45,212,191,0.34);background:#070B14">
            <span class="vc-badge-tl">ISL Interpreter</span>
            <iframe id="meetAvatar" data-avatar-sync src="<?php echo e(app_url('sambhav-avatar/embed.php?bg=dark&compact=1')); ?>" title="ISL Interpreter"></iframe>
          </div>
          <div class="vc-tile">
            <video id="remoteVideo" autoplay playsinline style="display:none"></video>
            <div id="remoteEmpty" style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;color:#94A3B8;text-align:center;padding:20px">
              <div style="width:62px;height:62px;border-radius:50%;background:rgba(255,255,255,0.06);display:grid;place-items:center"><?php echo ic('user', 26); ?></div>
              <div style="font-weight:700;color:#E2E8F0">Waiting for Caller</div>
              <div style="font-size:0.8rem">Share room code <strong style="color:#2DD4BF"><?php echo e($room); ?></strong></div>
            </div>
            <span class="vc-badge-bl" id="remoteNamePill">Caller Not Joined</span>
            <div class="vc-pip">
              <video id="localVideo" autoplay playsinline muted></video>
              <canvas id="localOverlay"></canvas>
              <div class="vc-pip-label">
                <span>You</span>
                <span class="vc-mini-dots"><i id="dotPose"></i><i id="dotLH"></i><i id="dotRH"></i></span>
              </div>
            </div>
          </div>
        </div>
      <?php else: ?>
        <!-- HEARING: Large Remote Deaf Caller + Medium White-BG Avatar Mirror + Smaller Self PiP -->
        <div class="vc-stage-normal">
          <div class="vc-tile">
            <video id="remoteVideo" autoplay playsinline style="display:none"></video>
            <div id="remoteEmpty" style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;color:#94A3B8;text-align:center;padding:20px">
              <div style="width:64px;height:64px;border-radius:50%;background:rgba(45,212,191,0.08);border:1px solid rgba(45,212,191,0.28);color:#2DD4BF;display:grid;place-items:center"><?php echo ic('user', 28); ?></div>
              <div style="font-weight:750;font-size:1rem;color:#E2E8F0">Waiting for Deaf Participant</div>
              <div style="font-size:0.82rem">Ask them to join room <strong style="color:#2DD4BF"><?php echo e($room); ?></strong></div>
            </div>
            <span class="vc-badge-bl" id="remoteNamePill">Waiting for Participant</span>
            <div class="vc-pip">
              <video id="localVideo" autoplay playsinline muted></video>
              <div class="vc-pip-label"><span>You</span></div>
            </div>
          </div>
          <div class="vc-tile" style="border-color:rgba(45,212,191,0.34);background:#070B14">
            <span class="vc-badge-tl">Preview Sent to Caller</span>
            <iframe id="meetAvatar" data-avatar-sync src="<?php echo e(app_url('sambhav-avatar/embed.php?bg=dark&compact=1')); ?>" title="ISL Preview"></iframe>
          </div>
        </div>
      <?php endif; ?>

      <!-- Live Captions & Sign Output / Speech Verification -->
      <div class="vc-caption-box" id="ccBox">
        <div class="vc-caption-meta">
          <span style="color:#2DD4BF"><?php echo $role === 'deaf' ? 'Live Captions &amp; Sign Output' : 'What You Spoke — Live Verification'; ?></span>
          <span id="verifyStatus" class="vc-verify-badge idle"><?php echo $role === 'deaf' ? 'Live' : 'Speak to verify'; ?></span>
        </div>
        <div class="vc-caption-text">
          <span id="meetCcText" style="min-width:0;overflow:hidden;text-overflow:ellipsis"><?php echo $role === 'deaf' ? 'Spoken words and recognized signs appear here automatically.' : 'Your spoken words appear here and mirror on the interpreter so you can verify accuracy.'; ?></span>
          <?php if ($role === 'normal'): ?>
            <button type="button" id="resendLastBtn" class="btn btn-sm btn-outline" style="padding:4px 12px;font-size:0.74rem;display:none">Edit</button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Clean Google Meet Controls with Share Screen -->
      <div class="vc-controls">
        <?php if ($role === 'normal'): ?>
          <select id="callSpeechLang" class="select" style="width:auto;padding:7px 11px;font-size:0.78rem;border-radius:999px">
            <option value="en" selected>EN</option>
            <option value="hi">HI</option>
          </select>
        <?php endif; ?>
        <button type="button" class="vc-ctrl-btn" id="micBtn" title="Microphone"><?php echo ic('mic', 18); ?></button>
        <button type="button" class="vc-ctrl-btn" id="camBtn" title="Camera"><?php echo ic('cam', 18); ?></button>
        <button type="button" class="vc-ctrl-btn" id="shareBtn" title="Share Screen"><?php echo ic('screen', 18); ?></button>
        <button type="button" class="vc-ctrl-btn active" id="ccToggleBtn" title="Captions">CC</button>
        <button type="button" class="vc-leave-btn" id="endCallBtn"><?php echo ic('phone_off', 16); ?> Leave</button>
      </div>
    </section>

    <aside class="vc-panel">
      <div class="vc-panel-head">
        <h2>Session Transcript</h2>
        <span style="font-size:0.66rem;font-weight:800;letter-spacing:0.1em;color:#A78BFA">LIVE SYNC</span>
      </div>
      <div class="vc-tx-list" id="meetChatLog">
        <div class="vc-msg peer">
          <div class="vc-msg-tag">Room <?php echo e($room); ?></div>
          Messages, speech, and recognized signs appear here in real time.
        </div>
      </div>
      <form class="vc-send-row" id="meetChatForm">
        <input type="text" id="meetChatInput" placeholder="<?php echo $role === 'normal' ? 'Type or fix message for caller...' : 'Type message to speak aloud...'; ?>">
        <button type="submit" class="vc-send-btn" title="Send"><?php echo ic('arrow_r', 17); ?></button>
      </form>
    </aside>
  </div>
</div>

<script src="<?php echo e(app_url('assets/js/offline-mic.js')); ?>?v=6"></script>
<script src="<?php echo e(app_url('assets/js/sign-client.js')); ?>?v=8"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
  const ROOM = <?php echo json_encode($room); ?>;
  const ROLE = <?php echo json_encode($role); ?>;
  const MY_ID = ROLE + '_' + Math.random().toString(36).slice(2, 9);
  const meetAvatar = document.getElementById('meetAvatar');
  const ccText = document.getElementById('meetCcText');
  const verifyStatus = document.getElementById('verifyStatus');
  const resendLastBtn = document.getElementById('resendLastBtn');
  const chatLog = document.getElementById('meetChatLog');
  const remoteVideo = document.getElementById('remoteVideo');
  const remoteEmpty = document.getElementById('remoteEmpty');
  const localVideo = document.getElementById('localVideo');
  const peerLabel = document.getElementById('peerCountLabel');
  const liveClock = document.getElementById('liveClock');

  let localStream = null, screenStream = null, pc = null, dc = null, lastSigId = 0, pollTimer = null;
  let micEnabled = true, camEnabled = true, ccEnabled = true, sharing = false;
  let lastOutgoingMsg = null, msgSeq = 0;

  const updateClock = () => { liveClock.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }); };
  updateClock(); setInterval(updateClock, 15000);

  document.getElementById('copyCodeBtn').onclick = () => { navigator.clipboard?.writeText(ROOM); Sambhav.toast('Room code copied'); };

  function addLog(tag, text, mine = false, msgId = null) {
    const d = document.createElement('div');
    d.className = 'vc-msg ' + (mine ? 'mine' : 'peer');
    if (msgId) d.setAttribute('data-msg-id', msgId);
    const ackHtml = (mine && ROLE === 'normal') ? '<span class="vc-ack-mark" data-ack>Sending</span>' : '';
    d.innerHTML = '<div class="vc-msg-tag"><span>' + tag + '</span>' + ackHtml + '</div>' + String(text).replace(/</g, '&lt;');
    chatLog.appendChild(d);
    chatLog.scrollTop = chatLog.scrollHeight;
    if (ccEnabled) ccText.textContent = '“' + text + '”';
  }
  function markDelivered(msgId) {
    const el = chatLog.querySelector('[data-msg-id="' + msgId + '"] [data-ack]');
    if (el) el.textContent = 'Delivered & Signed ✓';
    if (ROLE === 'normal' && verifyStatus) { verifyStatus.className = 'vc-verify-badge ack'; verifyStatus.textContent = 'Delivered & Signed ✓'; }
  }
  function sendData(obj) {
    if (dc && dc.readyState === 'open') {
      try { dc.send(JSON.stringify(obj)); return true; } catch (_) {}
    }
    // Reliable fallback via BroadcastChannel + api/signaling.php so speech/signs ALWAYS reach the avatar!
    if (typeof sigSend === 'function') {
      try { sigSend('peer_msg', obj); return true; } catch (_) {}
    }
    return false;
  }

  function sendOutgoing(kind, text) {
    const id = 'm' + (++msgSeq);
    lastOutgoingMsg = { kind, text, id };
    addLog(kind === 'speech' ? 'You · Speech' : (kind === 'sign' ? 'You · Sign' : 'You · Text'), text, true, id);
    // Hearing user ALSO sees the exact avatar gesture mirroring what they sent!
    if (ROLE === 'normal' && meetAvatar && (kind === 'speech' || kind === 'chat')) {
      Sambhav.sendToAvatar(meetAvatar, { type: 'signText', text, clear: true });
    }
    if (ROLE === 'normal' && verifyStatus) {
      const ok = sendData({ kind, text, id });
      verifyStatus.className = 'vc-verify-badge sent';
      verifyStatus.textContent = ok ? 'Sent — confirming...' : 'Previewing locally';
      if (resendLastBtn) resendLastBtn.style.display = 'inline-flex';
    } else {
      sendData({ kind, text, id });
    }
  }

  function handlePeerMsg(raw) {
    let msg = null; try { msg = JSON.parse(raw); } catch (_) { return; }
    if (msg.kind === 'delivery_ack' && msg.id) { markDelivered(msg.id); return; }
    if (msg.kind === 'sign') {
      addLog('Deaf Caller · Sign', msg.text, false);
      if (ROLE === 'normal') Sambhav.speak(msg.text);
      if (meetAvatar && ROLE === 'deaf') Sambhav.sendToAvatar(meetAvatar, { type: 'enqueueTextLive', text: msg.text });
    } else if (msg.kind === 'speech') {
      addLog('Caller · Speech', msg.text, false);
      if (meetAvatar && ROLE === 'deaf') Sambhav.sendToAvatar(meetAvatar, { type: 'enqueueTextLive', text: msg.text });
      if (msg.id) sendData({ kind: 'delivery_ack', id: msg.id });
    } else if (msg.kind === 'chat') {
      addLog('Caller · Text', msg.text, false);
      if (meetAvatar && ROLE === 'deaf') Sambhav.sendToAvatar(meetAvatar, { type: 'signText', text: msg.text, clear: false });
      if (ROLE === 'normal') Sambhav.speak(msg.text);
      if (msg.id) sendData({ kind: 'delivery_ack', id: msg.id });
    }
  }

  if (resendLastBtn) resendLastBtn.onclick = () => { if (!lastOutgoingMsg) return; const inp = document.getElementById('meetChatInput'); inp.value = lastOutgoingMsg.text; inp.focus(); };

  try {
    localStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
    localVideo.srcObject = localStream;
  } catch (_) { Sambhav.toast('Allow camera and microphone permissions to join.'); }

  let signClient = null, lastEmittedSign = '';
  if (ROLE === 'deaf') {
    signClient = new SambhavSignClient({
      videoEl: localVideo, overlayEl: document.getElementById('localOverlay'), threshold: 0.35,
      onLandmarks: (lm) => {
        document.getElementById('dotPose')?.classList.toggle('on', !!(lm && lm.pose));
        document.getElementById('dotLH')?.classList.toggle('on', !!(lm && (lm.lh || lm.left_hand)));
        document.getElementById('dotRH')?.classList.toggle('on', !!(lm && (lm.rh || lm.right_hand)));
      },
      onEmitSign: (label, conf) => {
        const clean = String(label || '').replace(/_/g, ' ').trim();
        const low = clean.toLowerCase();
        const c = Number(conf || 0);
        const REAL_SHORT = new Set(['hi','ok','no','go','me','we','up','in','on','my','do','is','it','to','he','she','yes']);
        if (!clean || (c > 0 && c < 0.52) || (low.length <= 2 && !REAL_SHORT.has(low))) return;
        if (low === lastEmittedSign.toLowerCase()) return;
        lastEmittedSign = clean;
        sendOutgoing('sign', clean);
        signClient.queueSignSpeech(clean, true);
        fetch('api/signaling.php?action=save_caption', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ room_id: ROOM, sender_id: MY_ID, sign_label: clean, confidence: c }) }).catch(() => {});
      }
    });
    if (localStream && localStream.getVideoTracks().length) signClient.start(localStream).catch(() => {});
  }

  const bc = ('BroadcastChannel' in window) ? new BroadcastChannel('sambhav-rtc-' + ROOM) : null;
  async function sigSend(msg_type, payload) {
    if (bc) { try { bc.postMessage({ sender_id: MY_ID, msg_type, payload }); } catch (_) {} }
    try { await fetch('api/signaling.php?action=send', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ room_id: ROOM, sender_id: MY_ID, msg_type, payload }) }); } catch (_) {}
  }

  function setupPC(isInit) {
    if (pc) return;
    const iceServers = (navigator.onLine !== false)
      ? [{ urls: ['stun:stun.l.google.com:19302', 'stun:stun1.l.google.com:19302'] }]
      : [];
    pc = new RTCPeerConnection({ iceServers });
    if (localStream) localStream.getTracks().forEach(t => pc.addTrack(t, localStream));
    pc.ontrack = (ev) => {
      remoteVideo.srcObject = ev.streams[0];
      remoteVideo.style.display = 'block';
      if (remoteEmpty) remoteEmpty.style.display = 'none';
      document.getElementById('remoteNamePill').textContent = ROLE === 'deaf' ? 'Hearing Caller' : 'Deaf Participant';
      peerLabel.innerHTML = '2 Participants Connected · <span>' + liveClock.textContent + '</span>';
    };
    pc.onicecandidate = (ev) => { if (ev.candidate) sigSend('candidate', ev.candidate.toJSON()); };
    if (isInit) {
      dc = pc.createDataChannel('sambhav-sync');
      dc.onmessage = (e) => handlePeerMsg(e.data);
      pc.createOffer().then(o => pc.setLocalDescription(o)).then(() => sigSend('offer', pc.localDescription.toJSON()));
    } else {
      pc.ondatachannel = (ev) => { dc = ev.channel; dc.onmessage = (e) => handlePeerMsg(e.data); };
    }
  }

  async function onSignalMessage(m) {
    if (!m || m.sender_id === MY_ID) return;
    if (m.msg_type === 'hello') {
      if (!pc && MY_ID > m.sender_id) setupPC(true);
      else if (!pc) sigSend('hello_ack', { role: ROLE });
    } else if (m.msg_type === 'hello_ack') {
      if (!pc && MY_ID > m.sender_id) setupPC(true);
    } else if (m.msg_type === 'offer') {
      if (!pc) setupPC(false);
      if (pc.signalingState === 'stable') {
        await pc.setRemoteDescription(new RTCSessionDescription(m.payload));
        const ans = await pc.createAnswer();
        await pc.setLocalDescription(ans);
        await sigSend('answer', pc.localDescription.toJSON());
      }
    } else if (m.msg_type === 'answer' && pc && pc.signalingState === 'have-local-offer') {
      await pc.setRemoteDescription(new RTCSessionDescription(m.payload));
    } else if (m.msg_type === 'candidate' && pc) {
      try { await pc.addIceCandidate(new RTCIceCandidate(m.payload)); } catch (_) {}
    } else if (m.msg_type === 'peer_msg' && m.payload) {
      handlePeerMsg(JSON.stringify(m.payload));
    } else if (m.msg_type === 'leave') {
      remoteVideo.style.display = 'none';
      if (remoteEmpty) remoteEmpty.style.display = 'flex';
      document.getElementById('remoteNamePill').textContent = 'Participant Left';
      peerLabel.innerHTML = 'Waiting for participant · <span>' + liveClock.textContent + '</span>';
      if (pc) { pc.close(); pc = null; dc = null; }
    }
  }

  if (bc) bc.onmessage = (ev) => onSignalMessage(ev.data);
  await sigSend('hello', { role: ROLE, name: <?php echo json_encode($myName); ?> });
  pollTimer = setInterval(async () => {
    try {
      const r = await fetch('api/signaling.php?action=poll&room_id=' + encodeURIComponent(ROOM) + '&sender_id=' + encodeURIComponent(MY_ID) + '&after_id=' + lastSigId);
      const j = await r.json();
      if (!j.ok || !j.messages) return;
      for (const m of j.messages) { lastSigId = Math.max(lastSigId, m.id); await onSignalMessage(m); }
    } catch (_) {}
  }, 850);

  // Share Screen toggle
  const shareBtn = document.getElementById('shareBtn');
  shareBtn.onclick = async () => {
    if (sharing) {
      if (screenStream) { screenStream.getTracks().forEach(t => t.stop()); screenStream = null; }
      const camTrack = localStream && localStream.getVideoTracks()[0];
      if (pc && camTrack) { const s = pc.getSenders().find(x => x.track && x.track.kind === 'video'); if (s) s.replaceTrack(camTrack); }
      localVideo.srcObject = localStream;
      sharing = false; shareBtn.classList.remove('active');
      Sambhav.toast('Screen sharing stopped');
      return;
    }
    try {
      screenStream = await navigator.mediaDevices.getDisplayMedia({ video: true, audio: false });
      const sTrack = screenStream.getVideoTracks()[0];
      if (pc) { const s = pc.getSenders().find(x => x.track && x.track.kind === 'video'); if (s) s.replaceTrack(sTrack); }
      localVideo.srcObject = screenStream;
      sharing = true; shareBtn.classList.add('active');
      sTrack.onended = () => { if (sharing) shareBtn.click(); };
      Sambhav.toast('Sharing screen');
    } catch (_) {}
  };

  // Speech Mic
  const langSel = document.getElementById('callSpeechLang');
  const getLang = () => langSel ? langSel.value : 'en';
  const offlineMic = new SambhavOfflineMic({
    lang: getLang(),
    onState: (st) => { if (ROLE === 'normal' && verifyStatus && st === 'transcribing') { verifyStatus.className = 'vc-verify-badge sent'; verifyStatus.textContent = 'Transcribing...'; } },
    onTranscript: (t) => { if (!micEnabled || !t) return; sendOutgoing('speech', t); },
    onError: () => {}
  });
  if (langSel) langSel.addEventListener('change', () => offlineMic.setLang(langSel.value));
  if (ROLE === 'normal') { offlineMic.start(getLang()).catch(() => {}); }
  else { micEnabled = false; document.getElementById('micBtn').classList.add('off'); document.getElementById('micBtn').innerHTML = <?php echo json_encode(ic('mic_off', 18)); ?>; }

  document.getElementById('micBtn').onclick = (e) => {
    micEnabled = !micEnabled;
    if (localStream) localStream.getAudioTracks().forEach(t => t.enabled = micEnabled);
    micEnabled ? offlineMic.start(getLang()).catch(() => {}) : offlineMic.stop();
    e.currentTarget.classList.toggle('off', !micEnabled);
    e.currentTarget.innerHTML = micEnabled ? <?php echo json_encode(ic('mic', 18)); ?> : <?php echo json_encode(ic('mic_off', 18)); ?>;
  };
  document.getElementById('camBtn').onclick = (e) => {
    camEnabled = !camEnabled;
    if (localStream) localStream.getVideoTracks().forEach(t => t.enabled = camEnabled);
    e.currentTarget.classList.toggle('off', !camEnabled);
    e.currentTarget.innerHTML = camEnabled ? <?php echo json_encode(ic('cam', 18)); ?> : <?php echo json_encode(ic('cam_off', 18)); ?>;
  };
  document.getElementById('ccToggleBtn').onclick = (e) => {
    ccEnabled = !ccEnabled;
    e.currentTarget.classList.toggle('active', ccEnabled);
    document.getElementById('ccBox').style.display = ccEnabled ? 'block' : 'none';
  };
  document.getElementById('meetChatForm').onsubmit = (e) => {
    e.preventDefault();
    const inp = document.getElementById('meetChatInput'), txt = inp.value.trim(); if (!txt) return;
    sendOutgoing('chat', txt);
    if (meetAvatar && ROLE === 'deaf') Sambhav.sendToAvatar(meetAvatar, { type: 'signText', text: txt, clear: false });
    inp.value = '';
  };
  document.getElementById('endCallBtn').onclick = async () => {
    clearInterval(pollTimer);
    if (signClient) signClient.stop();
    offlineMic.stop();
    if (screenStream) screenStream.getTracks().forEach(t => t.stop());
    if (bc) { try { bc.postMessage({ sender_id: MY_ID, msg_type: 'leave', payload: {} }); bc.close(); } catch (_) {} }
    await sigSend('leave', {});
    if (localStream) localStream.getTracks().forEach(t => t.stop());
    if (pc) pc.close();
    location.href = 'connect.php';
  };
});
</script>
<?php require_once __DIR__ . '/includes/global_widgets.php'; ?>
