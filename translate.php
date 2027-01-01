<?php
require_once __DIR__ . '/config/app.php';
$activeNav = 'translate';
$pageHeading = 'Live Translation';
$pageTitle = 'Translate · Sambhav';
$mode = $_GET['mode'] ?? 'text';
if (!in_array($mode, ['text','sign','split'], true)) $mode = 'text';

$quickTerms = [
    ['term'=>'NAMASTE','category'=>'WORD'],
    ['term'=>'HELLO','category'=>'WORD'],
    ['term'=>'THANK YOU','category'=>'PHRASE'],
    ['term'=>'GOOD MORNING','category'=>'PHRASE'],
    ['term'=>'HELP','category'=>'WORD'],
    ['term'=>'HOSPITAL','category'=>'WORD'],
    ['term'=>'WATER','category'=>'WORD'],
    ['term'=>'PLEASE','category'=>'WORD'],
];
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/app_shell_start.php';
?>

<!-- Sleek Mode Switcher -->
<div style="margin-bottom:18px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px">
  <div class="tab-row">
    <button type="button" class="tab-btn <?php echo $mode==='text'?'active':''; ?>" data-mode-btn="text">Voice / Text → ISL</button>
    <button type="button" class="tab-btn <?php echo $mode==='sign'?'active':''; ?>" data-mode-btn="sign">ISL Camera → Voice</button>
    <button type="button" class="tab-btn <?php echo $mode==='split'?'active':''; ?>" data-mode-btn="split">Both</button>
  </div>
  <span class="pill pill-teal" id="translateStatusPill"><span class="status-dot live"></span> Ready</span>
</div>

<div id="translateGrid" style="display:grid;gap:20px;grid-template-columns:1fr">

  <!-- Speech / Text -> ISL Interpreter -->
  <section id="panelTextToIsl" class="card" style="padding:20px;<?php echo $mode==='sign'?'display:none':''; ?>">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:16px">
      <div>
        <h2 style="margin:0;font-size:1.1rem;font-weight:750">ISL Sign Interpreter</h2>
        <div style="font-size:0.8rem;color:var(--text-muted)">Speak or type in English or Hindi</div>
      </div>
      <div style="display:flex;align-items:center;gap:8px">
        <select id="speechLang" class="select" style="width:auto;padding:6px 12px;font-size:0.8rem;border-radius:999px">
          <option value="en" selected>English</option>
          <option value="hi">हिन्दी (Hindi)</option>
          <option value="auto">Auto (EN / HI)</option>
        </select>
        <button type="button" class="btn btn-sm btn-outline" id="avatarResetBtn">Reset</button>
      </div>
    </div>

    <div id="textPanelInner" style="display:grid;grid-template-columns:1.12fr 0.88fr;gap:18px;align-items:stretch">
      <div class="avatar-stage" style="height:450px;background:#070B14">
        <iframe id="translateAvatar" data-avatar-sync src="<?php echo e(app_url('sambhav-avatar/embed.php?bg=dark&compact=1')); ?>" title="ISL Sign Interpreter" allow="microphone"></iframe>
      </div>

      <div style="display:flex;flex-direction:column;gap:12px">
        <div id="speechFeed" class="card card-soft" style="flex:1;min-height:210px;max-height:290px;overflow-y:auto;padding:14px;display:flex;flex-direction:column;gap:8px">
          <div style="color:var(--text-soft);font-size:0.86rem;margin:auto;text-align:center;padding:18px">
            Tap the microphone button and speak, or type a sentence below.
          </div>
        </div>

        <!-- Clean Composer with Inline Mic Button & Accurate Status -->
        <div class="card card-soft" style="padding:10px 12px;display:flex;flex-direction:column;gap:8px">
          <form id="signTextForm" style="display:flex;gap:8px;align-items:center">
            <button type="button" id="micToggleBtn" class="btn-icon accent" title="Start microphone" style="width:42px;height:42px;flex-shrink:0"><?php echo ic('mic', 18); ?></button>
            <input type="text" id="signTextInput" class="input" placeholder="Type a message to sign..." autocomplete="off" style="border-radius:999px">
            <button type="submit" class="btn btn-primary btn-sm" style="height:42px;padding:0 20px">Sign</button>
          </form>
          <div id="micLevelWrap" style="display:none;align-items:center;gap:10px;padding:2px 6px">
            <span id="micStateLabel" style="font-size:0.75rem;font-weight:700;color:var(--teal);white-space:nowrap">Listening...</span>
            <div class="progress-track" style="flex:1;height:5px"><div id="micVolBar" style="height:100%;width:0%;background:var(--teal);transition:width 0.08s"></div></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Camera -> Speech / Text (Refined Studio Controls) -->
  <section id="panelIslToText" class="card" style="padding:20px;<?php echo $mode==='text'?'display:none':''; ?>">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px">
      <div>
        <h2 style="margin:0;font-size:1.1rem;font-weight:750">Camera Sign Recognition</h2>
        <div style="font-size:0.8rem;color:var(--text-muted)">Keep your head, shoulders, and both hands visible inside the frame</div>
      </div>
      <div class="tab-row" style="padding:3px" id="viewModeTabs">
        <button type="button" class="tab-btn active" style="padding:6px 12px;font-size:0.76rem" data-prep="normal">Standard</button>
        <button type="button" class="tab-btn" style="padding:6px 12px;font-size:0.76rem" data-prep="bg_isolate">Focus</button>
        <button type="button" class="tab-btn" style="padding:6px 12px;font-size:0.76rem" data-prep="gray_edge">Low Light</button>
      </div>
    </div>

    <div id="signPanelInner" style="display:grid;grid-template-columns:1.12fr 0.88fr;gap:18px;align-items:stretch">
      <!-- Sleek Camera Frame with Integrated Floating Controls -->
      <div style="position:relative;border-radius:18px;overflow:hidden;background:radial-gradient(circle at 50% 45%,#10192b,#070b14);height:430px;border:1px solid var(--border-strong)">
        <video id="signVideo" autoplay playsinline muted style="width:100%;height:100%;object-fit:cover;transform:scaleX(-1);display:none"></video>
        <canvas id="signOverlay" style="position:absolute;inset:0;width:100%;height:100%;pointer-events:none"></canvas>

        <!-- Clean Idle Overlay -->
        <div id="camIdleOverlay" style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;text-align:center;padding:24px">
          <div style="width:62px;height:62px;border-radius:18px;background:var(--teal-soft);border:1px solid rgba(45,212,191,0.3);color:var(--teal);display:grid;place-items:center"><?php echo ic('cam', 26); ?></div>
          <div style="font-size:1.05rem;font-weight:750;color:#F8FAFC">Camera is off</div>
          <div style="font-size:0.84rem;color:var(--text-muted);max-width:280px">Start the camera to begin recognizing Indian Sign Language in real time.</div>
        </div>

        <!-- Top Status Pills (Only Clean Labels) -->
        <div style="position:absolute;top:14px;left:14px;right:14px;display:flex;justify-content:space-between;align-items:center;pointer-events:none">
          <span class="pill" style="background:rgba(6,10,18,0.82);backdrop-filter:blur(8px);color:#F1F5F9;border:1px solid rgba(255,255,255,0.12)" id="livePredPill">Standby</span>
          <span class="pill pill-neutral" style="background:rgba(6,10,18,0.82);backdrop-filter:blur(8px)" id="signAiBadge"><span class="status-dot warn"></span> Idle</span>
        </div>

        <!-- Floating Bottom Camera Control Dock (Clean Modern Design) -->
        <div style="position:absolute;bottom:16px;left:50%;transform:translateX(-50%);display:flex;align-items:center;gap:10px;padding:7px 10px;border-radius:999px;background:rgba(10,16,29,0.86);backdrop-filter:blur(12px);border:1px solid rgba(255,255,255,0.12);box-shadow:0 12px 32px rgba(0,0,0,0.45)">
          <button type="button" id="startCamBtn" class="btn btn-sm btn-primary" style="padding:9px 20px"><?php echo ic('cam', 15); ?> <span>Start Camera</span></button>
          <button type="button" id="undoSignBtn" class="btn-icon" title="Undo last word" style="width:36px;height:36px;color:#E2E8F0"><span style="font-size:0.78rem;font-weight:700">↺</span></button>
          <button type="button" id="clearSignBtn" class="btn-icon" title="Clear transcript" style="width:36px;height:36px;color:#E2E8F0"><?php echo ic('x', 15); ?></button>
        </div>

        <div id="guidanceBanner" style="display:none;position:absolute;bottom:74px;left:50%;transform:translateX(-50%);padding:7px 16px;border-radius:999px;background:rgba(45,212,191,0.92);color:#05221E;font-size:0.8rem;font-weight:700;white-space:nowrap"></div>

        <!-- Visual End-to-End Sign Hold Loading Bar -->
        <div id="signHoldWrap" style="position:absolute;left:0;right:0;bottom:0;height:6px;background:rgba(255,255,255,0.1);overflow:hidden;pointer-events:none">
          <div id="signHoldBar" style="height:100%;width:0%;background:linear-gradient(90deg,#2DD4BF,#8B5CF6);transition:width 0.08s linear,background 0.15s ease"></div>
        </div>
      </div>

      <!-- Clean Recognized Output Panel -->
      <div style="display:flex;flex-direction:column;gap:14px">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:space-between">
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
            <span class="pill pill-neutral" id="lmPosePill"><span class="status-dot warn"></span> Pose</span>
            <span class="pill pill-neutral" id="lmLhPill"><span class="status-dot warn"></span> Left Hand</span>
            <span class="pill pill-neutral" id="lmRhPill"><span class="status-dot warn"></span> Right Hand</span>
          </div>
          <label style="display:inline-flex;align-items:center;gap:6px;font-size:0.74rem;font-weight:700;color:var(--text-muted);white-space:nowrap">
            Hold
            <select id="holdTimeSel" class="select" style="width:auto;padding:4px 8px;font-size:0.74rem;border-radius:999px">
              <option value="500">0.5s</option>
              <option value="1000" selected>1.0s</option>
              <option value="1500">1.5s</option>
              <option value="2000">2.0s</option>
              <option value="3000">3.0s</option>
            </select>
          </label>
        </div>
        <div id="signedWordsBox" class="card card-soft" style="flex:1;min-height:190px;max-height:245px;overflow-y:auto;padding:16px;display:flex;flex-wrap:wrap;align-content:flex-start;gap:8px">
          <div style="width:100%;color:var(--text-soft);font-size:0.86rem;margin:auto;text-align:center">
            Recognized signs will appear here as you sign.
          </div>
        </div>

        <div>
          <label class="label">Translated Sentence</label>
          <div style="display:flex;gap:8px">
            <input type="text" id="composedInput" class="input" placeholder="Your translated text appears here...">
            <button type="button" id="sendToAvatarBtn" class="btn btn-violet btn-sm">Sign Back</button>
          </div>
        </div>

        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <button type="button" id="speakBtn" class="btn btn-sm btn-outline"><?php echo ic('volume', 15); ?> Speak</button>
          <button type="button" id="stopSpeakBtn" class="btn btn-sm btn-ghost">Stop Voice</button>
          <button type="button" id="undoSentenceBtn" class="btn btn-sm btn-outline">Undo</button>
          <button type="button" id="clearSentenceBtn" class="btn btn-sm btn-danger">Clear</button>
          <label style="font-size:0.8rem;color:var(--text-muted);display:inline-flex;align-items:center;gap:7px;margin-left:auto;cursor:pointer">
            <input type="checkbox" id="autoSpeakChk" checked style="accent-color:var(--teal);width:15px;height:15px"> Auto Voice
          </label>
        </div>
      </div>
    </div>
  </section>
</div>

<script src="<?php echo e(app_url('assets/js/offline-mic.js')); ?>?v=6"></script>
<script src="<?php echo e(app_url('assets/js/sign-client.js')); ?>?v=10"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const pText = document.getElementById('panelTextToIsl');
  const pSign = document.getElementById('panelIslToText');
  const grid = document.getElementById('translateGrid');
  const textInner = document.getElementById('textPanelInner');
  const signInner = document.getElementById('signPanelInner');
  const avatarFrame = document.getElementById('translateAvatar');
  const speechFeed = document.getElementById('speechFeed');
  const signInput = document.getElementById('signTextInput');
  const statusPill = document.getElementById('translateStatusPill');

  function setMode(m) {
    document.querySelectorAll('[data-mode-btn]').forEach(b => b.classList.toggle('active', b.getAttribute('data-mode-btn') === m));
    try {
      const u = new URL(location.href);
      if (u.searchParams.get('mode') !== m) {
        u.searchParams.set('mode', m);
        history.replaceState(null, '', u.pathname + u.search + u.hash);
      }
    } catch (_) {}
    if (m === 'text') {
      pText.style.display = 'block'; pSign.style.display = 'none'; grid.style.gridTemplateColumns = '1fr';
      textInner.style.gridTemplateColumns = window.innerWidth > 900 ? '1.12fr 0.88fr' : '1fr';
    } else if (m === 'sign') {
      pText.style.display = 'none'; pSign.style.display = 'block'; grid.style.gridTemplateColumns = '1fr';
      signInner.style.gridTemplateColumns = window.innerWidth > 900 ? '1.12fr 0.88fr' : '1fr';
    } else {
      pText.style.display = 'block'; pSign.style.display = 'block';
      grid.style.gridTemplateColumns = window.innerWidth > 1100 ? '1fr 1fr' : '1fr';
      textInner.style.gridTemplateColumns = '1fr'; signInner.style.gridTemplateColumns = '1fr';
    }
  }
  document.querySelectorAll('[data-mode-btn]').forEach(b => b.addEventListener('click', () => setMode(b.getAttribute('data-mode-btn'))));
  setMode(<?php echo json_encode($mode); ?>);

  let hasFeed = false;
  function addFeedBubble(who, text) {
    if (!hasFeed) { speechFeed.innerHTML = ''; hasFeed = true; }
    const d = document.createElement('div');
    d.className = 'chat-bubble ' + (who === 'user' ? 'user' : 'bot');
    d.textContent = text;
    speechFeed.appendChild(d);
    speechFeed.scrollTop = speechFeed.scrollHeight;
  }

  window.addEventListener('message', (ev) => {
    const d = ev.data;
    if (!d || d.source !== 'sambhav-avatar') return;
    if (d.type === 'status') {
      statusPill.innerHTML = '<span class="status-dot ' + (d.busy ? 'warn' : 'live') + '"></span> ' + (d.busy ? 'Signing' : 'Ready');
    }
  });

  document.getElementById('signTextForm').addEventListener('submit', (e) => {
    e.preventDefault();
    const txt = signInput.value.trim(); if (!txt) return;
    addFeedBubble('user', txt);
    Sambhav.sendToAvatar(avatarFrame, { type: 'signText', text: txt, clear: true });
    signInput.value = '';
  });
  document.querySelectorAll('[data-quick-term]').forEach(b => b.addEventListener('click', () => {
    const t = b.getAttribute('data-quick-term'), c = b.getAttribute('data-quick-cat');
    addFeedBubble('user', b.textContent);
    Sambhav.sendToAvatar(avatarFrame, { type: 'playSingle', term: t, category: c });
  }));
  document.getElementById('avatarResetBtn').addEventListener('click', () => Sambhav.sendToAvatar(avatarFrame, { type: 'resetPose' }));

  // Live Offline Multilingual Microphone (auto-stops cleanly on error — zero fake blinking!)
  const micBtn = document.getElementById('micToggleBtn');
  const langSel = document.getElementById('speechLang');
  const micLevelWrap = document.getElementById('micLevelWrap');
  const micVolBar = document.getElementById('micVolBar');
  const micStateLabel = document.getElementById('micStateLabel');
  let micOn = false;

  function resetMicUI() {
    micOn = false;
    micLevelWrap.style.display = 'none';
    micVolBar.style.width = '0%';
    micBtn.classList.remove('pulse-teal');
    micBtn.style.background = '';
    micBtn.style.color = '';
  }

  const offlineMic = new SambhavOfflineMic({
    lang: langSel.value,
    onState: (st) => {
      if (!micOn) return;
      if (st === 'transcribing') micStateLabel.textContent = 'Processing speech...';
      else if (st === 'speech') micStateLabel.textContent = 'Voice detected...';
      else if (st === 'listening') micStateLabel.textContent = 'Listening...';
      else if (st === 'idle') resetMicUI();
    },
    onLevel: (lvl) => { if (micOn) micVolBar.style.width = lvl + '%'; },
    onTranscript: (text) => {
      addFeedBubble('user', text);
      Sambhav.sendToAvatar(avatarFrame, { type: 'enqueueTextLive', text });
    },
    onError: (err) => {
      resetMicUI();
      Sambhav.toast(err || 'Microphone service unavailable.');
    }
  });
  langSel.addEventListener('change', () => offlineMic.setLang(langSel.value));
  micBtn.addEventListener('click', async () => {
    if (micOn) {
      offlineMic.stop();
      resetMicUI();
      return;
    }
    micOn = true;
    micLevelWrap.style.display = 'flex';
    micStateLabel.textContent = 'Starting mic...';
    micBtn.classList.add('pulse-teal');
    micBtn.style.background = '#F87171'; micBtn.style.color = '#310808';
    await offlineMic.start(langSel.value);
    if (!offlineMic.running) resetMicUI();
  });

  // Live Camera Sign Recognition
  const badge = document.getElementById('signAiBadge');
  const livePred = document.getElementById('livePredPill');
  const guidance = document.getElementById('guidanceBanner');
  const wordsBox = document.getElementById('signedWordsBox');
  const composed = document.getElementById('composedInput');
  const startCamBtn = document.getElementById('startCamBtn');
  const signVideo = document.getElementById('signVideo');
  const camIdleOverlay = document.getElementById('camIdleOverlay');
  let signedList = [], camOn = false;

  const holdBar = document.getElementById('signHoldBar');
  const holdSel = document.getElementById('holdTimeSel');
  let holdMs = 1000;
  try {
    const savedHold = localStorage.getItem('sambhav_hold_ms');
    if (savedHold && ['500','1000','1500','2000','3000'].includes(savedHold)) {
      holdMs = parseInt(savedHold, 10);
      holdSel.value = savedHold;
    }
  } catch (_) {}
  holdSel.addEventListener('change', () => {
    holdMs = parseInt(holdSel.value, 10) || 1000;
    try { localStorage.setItem('sambhav_hold_ms', String(holdMs)); } catch (_) {}
    resetHoldState();
  });

  let holdLabel = '', holdStartTs = 0, lockedLabel = '', lastEmitAt = 0;
  function resetHoldState() {
    holdLabel = ''; holdStartTs = 0;
    holdBar.style.width = '0%';
    holdBar.style.background = 'linear-gradient(90deg,#2DD4BF,#8B5CF6)';
  }
  function commitSign(label, conf) {
    const clean = String(label || '').replace(/_/g, ' ').trim();
    if (!clean) return;
    signedList.push(clean);
    renderWords();
    composed.value = signedList.join(' ');
    if (document.getElementById('autoSpeakChk').checked) client.queueSignSpeech(clean, true);
    fetch('api/signaling.php?action=save_caption', {
      method: 'POST', headers: {'Content-Type':'application/json'},
      body: JSON.stringify({ room_id: 'solo', sender_id: 'local', sign_label: clean, confidence: Number(conf || 0) })
    }).catch(() => {});
  }

  const client = new SambhavSignClient({
    videoEl: signVideo,
    overlayEl: document.getElementById('signOverlay'),
    threshold: 0.35,
    onStatus: (state) => {
      badge.className = 'pill ' + (state === 'live' ? 'pill-teal' : (state === 'error' ? 'pill-danger' : 'pill-neutral'));
      badge.innerHTML = '<span class="status-dot ' + (state === 'live' ? 'live' : (state === 'error' ? 'off' : 'warn')) + '"></span>' + (state === 'live' ? 'Active' : (state === 'error' ? 'Offline' : 'Idle'));
    },
    onLandmarks: (lm) => {
      const setDot = (id, on, lbl) => {
        const el = document.getElementById(id);
        if (!el) return;
        el.className = 'pill ' + (on ? 'pill-teal' : 'pill-neutral');
        el.innerHTML = '<span class="status-dot ' + (on ? 'live' : 'warn') + '"></span> ' + lbl;
      };
      setDot('lmPosePill', !!(lm && lm.pose), 'Pose');
      setDot('lmLhPill', !!(lm && (lm.lh || lm.left_hand)), 'Left Hand');
      setDot('lmRhPill', !!(lm && (lm.rh || lm.right_hand)), 'Right Hand');
    },
    onPrediction: (p) => {
      if (p.state === 'idle' || !p.current_label) {
        livePred.textContent = 'Waiting for sign';
        lockedLabel = '';
        resetHoldState();
        return;
      }
      const raw = String(p.current_label).replace(/_/g, ' ').trim();
      const key = raw.toLowerCase();
      const nice = raw.charAt(0).toUpperCase() + raw.slice(1).toLowerCase();
      const pct = Math.round(Number(p.confidence || 0) * 100);
      livePred.textContent = nice + ' · ' + pct + '%';

      // Hold-to-lock bar: prevents "L L L L L" when holding one sign for 3-4 seconds!
      if (lockedLabel && key === lockedLabel) {
        holdBar.style.width = '100%';
        holdBar.style.background = '#34D399';
        return;
      }
      const now = Date.now();
      if (key !== holdLabel) {
        lockedLabel = '';
        holdLabel = key;
        holdStartTs = now;
        holdBar.style.width = '8%';
        holdBar.style.background = 'linear-gradient(90deg,#2DD4BF,#8B5CF6)';
        return;
      }
      const progress = Math.min(1, (now - holdStartTs) / Math.max(200, holdMs));
      holdBar.style.width = Math.round(progress * 100) + '%';
      if (progress >= 1) {
        lockedLabel = key;
        lastEmitAt = now;
        holdBar.style.background = '#34D399';
        commitSign(raw, p.confidence || 0);
      }
    },
    onEmitSign: () => {
      // Handled smoothly by the user-configurable Hold Time bar above so holding 3-4s never spams repeats!
    },
    onGuidance: (tip) => {
      if (tip && tip.text) {
        guidance.textContent = tip.text; guidance.style.display = 'block';
        setTimeout(() => { guidance.style.display = 'none'; }, 3000);
      }
    }
  });

  function renderWords() {
    if (!signedList.length) {
      wordsBox.innerHTML = '<div style="width:100%;color:var(--text-soft);font-size:0.86rem;margin:auto;text-align:center">Recognized signs will appear here cleanly as you sign.</div>';
      return;
    }
    wordsBox.innerHTML = '';
    const view = signedList.slice(-14);
    view.forEach((w, idx) => {
      const s = document.createElement('span');
      const isLatest = (idx === view.length - 1);
      s.className = 'pill ' + (isLatest ? 'pill-teal' : 'pill-neutral');
      s.textContent = w;
      wordsBox.appendChild(s);
    });
    wordsBox.scrollTop = wordsBox.scrollHeight;
  }

  startCamBtn.addEventListener('click', async () => {
    if (camOn) {
      camOn = false; client.stop();
      lockedLabel = ''; resetHoldState();
      signVideo.style.display = 'none';
      camIdleOverlay.style.display = 'flex';
      livePred.textContent = 'Standby';
      startCamBtn.className = 'btn btn-sm btn-primary';
      startCamBtn.querySelector('span').textContent = 'Start Camera';
      return;
    }
    try {
      signVideo.style.display = 'block';
      camIdleOverlay.style.display = 'none';
      await client.start(); camOn = true;
      startCamBtn.className = 'btn btn-sm btn-danger';
      startCamBtn.querySelector('span').textContent = 'Stop Camera';
    } catch (e) {
      signVideo.style.display = 'none';
      camIdleOverlay.style.display = 'flex';
      Sambhav.toast(e.message || 'Camera unavailable');
    }
  });

  document.querySelectorAll('#viewModeTabs [data-prep]').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#viewModeTabs [data-prep]').forEach(b => b.classList.toggle('active', b === btn));
      client.setPreprocess(btn.getAttribute('data-prep'));
    });
  });

  const doUndoSign = () => {
    signedList.pop();
    client.stopSpeak();
    client.undo();
    renderWords();
    composed.value = signedList.join(' ');
  };
  const doClearSign = () => {
    signedList = [];
    lockedLabel = '';
    resetHoldState();
    client.stopSpeak();
    client.clear();
    renderWords();
    composed.value = '';
    livePred.textContent = camOn ? 'Waiting for sign' : 'Standby';
  };
  document.getElementById('undoSignBtn').addEventListener('click', doUndoSign);
  document.getElementById('clearSignBtn').addEventListener('click', doClearSign);
  document.getElementById('undoSentenceBtn').addEventListener('click', doUndoSign);
  document.getElementById('clearSentenceBtn').addEventListener('click', doClearSign);
  document.getElementById('speakBtn').addEventListener('click', () => client.speak(composed.value || signedList.join(' '), true));
  document.getElementById('stopSpeakBtn').addEventListener('click', () => client.stopSpeak());
  document.getElementById('sendToAvatarBtn').addEventListener('click', () => {
    const t = composed.value.trim(); if (!t) return;
    setMode('split'); Sambhav.sendToAvatar(avatarFrame, { type: 'signText', text: t, clear: true });
  });
});
</script>
<?php require_once __DIR__ . '/includes/app_shell_end.php'; ?>
