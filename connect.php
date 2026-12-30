<?php
require_once __DIR__ . '/config/app.php';
$activeNav = 'connect';
$pageHeading = 'Video Call Lobby';
$pageTitle = 'Video Call · Sambhav';
$u = current_user();

$recentCalls = [];
if ($pdo = sambhav_db('sambhav_platform')) {
    try {
        if ($u) {
            $stmt = $pdo->prepare("SELECT room_code, participant_role, status, created_at FROM call_history WHERE user_id = ? ORDER BY id DESC LIMIT 6");
            $stmt->execute([(int)$u['id']]);
            $recentCalls = $stmt->fetchAll();
        }
    } catch (Throwable $e) {}
}
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/app_shell_start.php';
?>

<!-- One-Time Pre-Call Checklist (Clean Generic Visual Diagrams — Zero School Photos!) -->
<div class="modal-backdrop" id="setupGuideModal" role="dialog" aria-modal="true">
  <div class="modal-panel" style="max-width:820px">
    <div class="modal-head">
      <div>
        <div style="font-weight:800;font-size:1.1rem">Quick Camera &amp; Lighting Checklist</div>
        <div style="font-size:0.82rem;color:var(--text-muted)">Set up once for crisp video and accurate sign recognition</div>
      </div>
      <button type="button" class="btn-icon" data-close-modal aria-label="Close"><?php echo ic('x', 16); ?></button>
    </div>
    <div class="modal-body">
      <div class="grid-2" style="gap:16px">
        <div class="card card-soft media-card">
          <div class="media-card-img" style="aspect-ratio:16/9"><img src="<?php echo e(app_url('assets/img/ui/dash_connect.jpg')); ?>" alt="Upper-body framing"></div>
          <div class="media-card-body" style="padding:14px 16px;gap:4px">
            <strong style="font-size:0.94rem">1. Upper-Body Framing</strong>
            <span style="font-size:0.82rem;color:var(--text-muted)">Sit 2–4 feet back so your face, shoulders, and both hands fit clearly inside the frame.</span>
          </div>
        </div>
        <div class="card card-soft media-card">
          <div class="media-card-img" style="aspect-ratio:16/9"><img src="<?php echo e(app_url('assets/img/ui/dash_translate.jpg')); ?>" alt="Even front lighting"></div>
          <div class="media-card-body" style="padding:14px 16px;gap:4px">
            <strong style="font-size:0.94rem">2. Even Front Lighting</strong>
            <span style="font-size:0.82rem;color:var(--text-muted)">Keep soft light in front of you and avoid sitting with a bright window directly behind you.</span>
          </div>
        </div>
        <div class="card card-soft media-card">
          <div class="media-card-img" style="aspect-ratio:16/9"><img src="<?php echo e(app_url('assets/img/ui/dash_learn.jpg')); ?>" alt="Calm backdrop"></div>
          <div class="media-card-body" style="padding:14px 16px;gap:4px">
            <strong style="font-size:0.94rem">3. Calm Backdrop</strong>
            <span style="font-size:0.82rem;color:var(--text-muted)">Choose a steady, uncluttered background behind you for sharper hand detection.</span>
          </div>
        </div>
        <div class="card card-soft media-card">
          <div class="media-card-img" style="aspect-ratio:16/9"><img src="<?php echo e(app_url('assets/img/ui/cultural_pledge.jpg')); ?>" alt="Chest-level signing"></div>
          <div class="media-card-body" style="padding:14px 16px;gap:4px">
            <strong style="font-size:0.94rem">4. Natural Chest Height</strong>
            <span style="font-size:0.82rem;color:var(--text-muted)">Sign comfortably at chest level with your fingers clearly visible and unhurried.</span>
          </div>
        </div>
      </div>
    </div>
    <div class="modal-foot">
      <label style="font-size:0.8rem;color:var(--text-muted);display:inline-flex;align-items:center;gap:6px;cursor:pointer">
        <input type="checkbox" id="hideGuideChk" style="accent-color:var(--teal)"> Don’t show this again
      </label>
      <button type="button" class="btn btn-sm btn-primary" data-close-modal>Continue to Lobby</button>
    </div>
  </div>
</div>

<style>
  .lob-ctrl-btn {
    width: 44px; height: 44px; border-radius: 50%; border: 1px solid rgba(255,255,255,0.18);
    background: rgba(15,23,42,0.86); color: #F8FAFC; display: grid; place-items: center; cursor: pointer;
    transition: transform 0.18s ease, background 0.22s ease, border-color 0.22s ease, color 0.22s ease;
  }
  .lob-ctrl-btn:hover { transform: scale(1.06); border-color: var(--teal); }
  .lob-ctrl-btn.is-on { background: rgba(45,212,191,0.2); border-color: var(--teal); color: var(--teal); }
  .lob-ctrl-btn.is-off { background: rgba(239,68,68,0.24); border-color: #F87171; color: #FCA5A5; }
</style>

<div class="grid-2" style="grid-template-columns:1.25fr 0.75fr;gap:24px;align-items:stretch;margin-bottom:24px">
  <!-- Elevated Studio Camera Preview -->
  <div class="card" style="padding:18px;display:flex;flex-direction:column;gap:14px;background:linear-gradient(155deg,rgba(14,22,38,0.96),rgba(8,13,24,0.96));border:1px solid rgba(45,212,191,0.22);box-shadow:0 22px 54px rgba(0,0,0,0.42)">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
      <div style="display:flex;align-items:center;gap:9px">
        <span style="width:9px;height:9px;border-radius:50%;background:var(--teal);box-shadow:0 0 0 4px rgba(45,212,191,0.18)"></span>
        <strong style="font-size:0.96rem">Studio Preview</strong>
      </div>
      <span id="camCheckStatus" class="pill pill-neutral">Standby</span>
    </div>

    <div style="position:relative;border-radius:18px;overflow:hidden;background:radial-gradient(circle at 50% 42%,#131d30,#070b14);height:396px;display:grid;place-items:center;border:1px solid rgba(255,255,255,0.1)">
      <video id="lobbyVideo" autoplay playsinline muted style="width:100%;height:100%;object-fit:cover;transform:scaleX(-1);opacity:0;transition:opacity 0.28s ease;display:block"></video>
      <div id="lobbyPlaceholder" style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;color:var(--text-muted);padding:24px;transition:opacity 0.25s ease">
        <div style="width:68px;height:68px;border-radius:20px;background:rgba(45,212,191,0.1);border:1px solid rgba(45,212,191,0.28);color:var(--teal);display:grid;place-items:center;margin:0 auto 14px"><?php echo ic('cam', 28); ?></div>
        <div style="font-weight:750;font-size:1.05rem;color:var(--text)">Ready to check your setup</div>
        <div style="font-size:0.84rem;margin-top:4px;max-width:260px">Toggle camera or microphone below before entering your room.</div>
      </div>

      <div style="position:absolute;bottom:16px;left:50%;transform:translateX(-50%);display:flex;gap:12px;padding:8px 16px;border-radius:999px;background:rgba(10,16,29,0.9);backdrop-filter:blur(12px);border:1px solid rgba(255,255,255,0.14);box-shadow:0 12px 28px rgba(0,0,0,0.45)">
        <button type="button" id="testMicBtn" class="lob-ctrl-btn" title="Toggle microphone"><?php echo ic('mic_off', 18); ?></button>
        <button type="button" id="testCamBtn" class="lob-ctrl-btn" title="Toggle camera"><?php echo ic('cam_off', 18); ?></button>
      </div>
    </div>

    <div style="display:flex;align-items:center;gap:12px;padding:2px 4px">
      <span style="font-size:0.78rem;font-weight:700;color:var(--text-muted);white-space:nowrap">Audio Input</span>
      <div class="progress-track" style="flex:1;height:6px"><div id="micLevelBar" style="height:100%;width:0%;background:linear-gradient(90deg,var(--teal),var(--violet));transition:width 0.08s"></div></div>
    </div>
  </div>

  <!-- Sleek Create / Join Card -->
  <div class="card" style="padding:26px;display:flex;flex-direction:column;justify-content:space-between;gap:20px;background:linear-gradient(155deg,rgba(14,22,38,0.96),rgba(10,15,28,0.96));border:1px solid rgba(255,255,255,0.1)">
    <div>
      <div class="tab-row" style="display:grid;grid-template-columns:1fr 1fr;width:100%;margin-bottom:22px">
        <button type="button" class="tab-btn active" id="tabHostCall">Create Room</button>
        <button type="button" class="tab-btn" id="tabJoinCall">Join Room</button>
      </div>

      <h2 style="margin:0 0 6px;font-size:1.38rem;font-weight:800;letter-spacing:-0.02em">Start a Call</h2>
      <p style="margin:0 0 22px;font-size:0.87rem;color:var(--text-muted);line-height:1.5" id="roomHint">Generate a room code when you are ready, then share it to invite someone.</p>

      <div style="margin-bottom:20px">
        <label class="label">Room Code</label>
        <div style="display:flex;gap:8px;align-items:center">
          <div style="position:relative;flex:1">
            <input type="text" id="roomCodeInput" class="input" value="" placeholder="No code generated yet" style="font-family:var(--font-mono);font-weight:800;letter-spacing:0.1em;text-transform:uppercase;padding-right:36px">
            <button type="button" id="clearRoomBtn" title="Clear room code" aria-label="Clear room code" style="position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:transparent;color:var(--text-muted);cursor:pointer;display:none;padding:4px"><?php echo ic('x', 15); ?></button>
          </div>
          <button type="button" id="genRoomBtn" class="btn btn-outline btn-sm">Generate</button>
          <button type="button" id="copyRoomBtn" class="btn btn-outline btn-sm" style="display:none"><?php echo ic('copy', 14); ?></button>
        </div>
      </div>

      <label class="label">Choose Your View</label>
      <div style="display:flex;flex-direction:column;gap:10px">
        <button type="button" class="a11y-opt active" data-pick-role="deaf" style="display:flex;align-items:center;gap:12px">
          <span style="width:36px;height:36px;border-radius:10px;background:var(--teal-soft);color:var(--teal);display:grid;place-items:center;flex-shrink:0"><?php echo ic('hand', 18); ?></span>
          <span><strong>Sign Language User</strong><span>Large interpreter, caller video &amp; live captions</span></span>
        </button>
        <button type="button" class="a11y-opt" data-pick-role="normal" style="display:flex;align-items:center;gap:12px">
          <span style="width:36px;height:36px;border-radius:10px;background:var(--violet-soft);color:var(--violet);display:grid;place-items:center;flex-shrink:0"><?php echo ic('mic', 18); ?></span>
          <span><strong>Hearing Participant</strong><span>Caller view, interpreter preview &amp; live verification</span></span>
        </button>
      </div>
    </div>

    <button type="button" id="launchCallBtn" class="btn btn-lg btn-primary" style="width:100%"><?php echo ic('video', 17); ?> <span id="launchCallLabel">Create &amp; Enter Room</span></button>
  </div>
</div>

<?php if ($recentCalls): ?>
<section class="card" style="padding:18px 20px">
  <h3 style="margin:0 0 12px;font-size:0.95rem;font-weight:750">Recent Rooms</h3>
  <div class="grid-3" style="gap:12px">
    <?php foreach ($recentCalls as $c): ?>
      <a href="<?php echo e(app_url('meet.php?room=' . urlencode($c['room_code']) . '&role=' . urlencode($c['participant_role']))); ?>" class="card card-soft card-hover" style="padding:13px 15px;display:flex;align-items:center;justify-content:space-between;gap:10px">
        <div>
          <div style="font-family:var(--font-mono);font-weight:800;font-size:0.94rem"><?php echo e($c['room_code']); ?></div>
          <div style="font-size:0.74rem;color:var(--text-muted)"><?php echo $c['participant_role']==='deaf'?'Sign Language':'Hearing'; ?> · <?php echo date('d M, g:i A', strtotime($c['created_at'])); ?></div>
        </div>
        <span class="pill pill-teal">Rejoin</span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const IC_MIC = <?php echo json_encode(ic('mic', 18)); ?>;
  const IC_MIC_OFF = <?php echo json_encode(ic('mic_off', 18)); ?>;
  const IC_CAM = <?php echo json_encode(ic('cam', 18)); ?>;
  const IC_CAM_OFF = <?php echo json_encode(ic('cam_off', 18)); ?>;

  let role = 'deaf', mode = 'host';
  let camStream = null, micStream = null, audioCtx = null, rafId = null;
  const video = document.getElementById('lobbyVideo');
  const placeholder = document.getElementById('lobbyPlaceholder');
  const micBar = document.getElementById('micLevelBar');
  const statusEl = document.getElementById('camCheckStatus');
  const testCamBtn = document.getElementById('testCamBtn');
  const testMicBtn = document.getElementById('testMicBtn');
  const roomInput = document.getElementById('roomCodeInput');
  const clearBtn = document.getElementById('clearRoomBtn');
  const genBtn = document.getElementById('genRoomBtn');
  const copyBtn = document.getElementById('copyRoomBtn');
  const guideModal = document.getElementById('setupGuideModal');
  const launchLbl = document.getElementById('launchCallLabel');
  const roomHint = document.getElementById('roomHint');

  try { if (localStorage.getItem('sambhav_hide_guide') !== '1') guideModal.classList.add('open'); } catch (_) { guideModal.classList.add('open'); }
  document.getElementById('hideGuideChk').onchange = (e) => { try { localStorage.setItem('sambhav_hide_guide', e.target.checked ? '1' : '0'); } catch (_) {} };

  function syncStatus() {
    if (camStream && micStream) { statusEl.className = 'pill pill-teal'; statusEl.textContent = 'Camera & Mic On'; }
    else if (camStream) { statusEl.className = 'pill pill-teal'; statusEl.textContent = 'Camera On'; }
    else if (micStream) { statusEl.className = 'pill pill-teal'; statusEl.textContent = 'Mic On'; }
    else { statusEl.className = 'pill pill-neutral'; statusEl.textContent = 'Standby'; }
  }

  // True smooth ON/OFF toggle for Camera
  testCamBtn.onclick = async () => {
    if (camStream) {
      camStream.getTracks().forEach(t => t.stop());
      camStream = null;
      video.srcObject = null;
      video.style.opacity = '0';
      placeholder.style.opacity = '1';
      placeholder.style.pointerEvents = 'auto';
      testCamBtn.className = 'lob-ctrl-btn is-off';
      testCamBtn.innerHTML = IC_CAM_OFF;
      syncStatus();
      return;
    }
    try {
      camStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
      video.srcObject = camStream;
      video.style.opacity = '1';
      placeholder.style.opacity = '0';
      placeholder.style.pointerEvents = 'none';
      testCamBtn.className = 'lob-ctrl-btn is-on';
      testCamBtn.innerHTML = IC_CAM;
      syncStatus();
    } catch (_) {
      Sambhav.toast('Allow camera access to preview video.');
    }
  };

  // True smooth ON/OFF toggle for Microphone
  testMicBtn.onclick = async () => {
    if (micStream) {
      if (rafId) cancelAnimationFrame(rafId);
      rafId = null;
      micStream.getTracks().forEach(t => t.stop());
      micStream = null;
      try { audioCtx && audioCtx.close(); } catch (_) {}
      audioCtx = null;
      micBar.style.width = '0%';
      testMicBtn.className = 'lob-ctrl-btn is-off';
      testMicBtn.innerHTML = IC_MIC_OFF;
      syncStatus();
      return;
    }
    try {
      micStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: false });
      audioCtx = new (window.AudioContext || window.webkitAudioContext)();
      const src = audioCtx.createMediaStreamSource(micStream);
      const analyser = audioCtx.createAnalyser(); analyser.fftSize = 256; src.connect(analyser);
      const data = new Uint8Array(analyser.frequencyBinCount);
      const tick = () => {
        if (!micStream) return;
        analyser.getByteFrequencyData(data);
        micBar.style.width = Math.min(100, Math.round((data.reduce((a,b)=>a+b,0)/data.length)*2.4)) + '%';
        rafId = requestAnimationFrame(tick);
      };
      tick();
      testMicBtn.className = 'lob-ctrl-btn is-on';
      testMicBtn.innerHTML = IC_MIC;
      syncStatus();
    } catch (_) {
      Sambhav.toast('Allow microphone access to check audio level.');
    }
  };

  function makeCode() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    let out = '';
    for (let i = 0; i < 6; i++) out += chars[Math.floor(Math.random() * chars.length)];
    return out;
  }
  function syncCodeBtns() {
    const has = roomInput.value.trim().length > 0;
    clearBtn.style.display = has ? 'inline-flex' : 'none';
    copyBtn.style.display = has ? 'inline-flex' : 'none';
  }
  roomInput.addEventListener('input', syncCodeBtns);
  clearBtn.onclick = () => { roomInput.value = ''; syncCodeBtns(); roomInput.focus(); };
  genBtn.onclick = () => { roomInput.value = makeCode(); syncCodeBtns(); Sambhav.toast('Room code created'); };
  copyBtn.onclick = () => {
    if (!roomInput.value.trim()) return;
    navigator.clipboard?.writeText(roomInput.value.trim().toUpperCase());
    Sambhav.toast('Room code copied');
  };

  document.getElementById('tabHostCall').onclick = (e) => {
    mode = 'host'; e.currentTarget.classList.add('active');
    document.getElementById('tabJoinCall').classList.remove('active');
    genBtn.style.display = 'inline-flex';
    roomInput.placeholder = 'No code generated yet';
    roomHint.textContent = 'Generate a room code when you are ready, then share it to invite someone.';
    launchLbl.textContent = 'Create & Enter Room';
  };
  document.getElementById('tabJoinCall').onclick = (e) => {
    mode = 'join'; e.currentTarget.classList.add('active');
    document.getElementById('tabHostCall').classList.remove('active');
    genBtn.style.display = 'none'; roomInput.value = '';
    roomInput.placeholder = 'Enter 6-character code';
    roomHint.textContent = 'Enter the room code shared by the call host to join immediately.';
    launchLbl.textContent = 'Join Room';
    syncCodeBtns(); roomInput.focus();
  };
  document.querySelectorAll('[data-pick-role]').forEach(btn => btn.addEventListener('click', () => {
    role = btn.getAttribute('data-pick-role');
    document.querySelectorAll('[data-pick-role]').forEach(b => b.classList.toggle('active', b === btn));
  }));

  document.getElementById('launchCallBtn').onclick = async () => {
    let code = roomInput.value.trim().toUpperCase().replace(/[^A-Z0-9\-]/g, '');
    if (!code && mode === 'host') { code = makeCode(); roomInput.value = code; syncCodeBtns(); }
    if (!code) { Sambhav.toast('Enter a room code to join.'); return; }
    if (camStream) { camStream.getTracks().forEach(t => t.stop()); camStream = null; }
    if (micStream) { micStream.getTracks().forEach(t => t.stop()); micStream = null; }
    try {
      await fetch('api/signaling.php?action=log_call', {
        method: 'POST', headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ room_code: code, role, status: mode === 'host' ? 'CREATED' : 'JOINED' })
      });
    } catch (_) {}
    location.href = 'meet.php?room=' + encodeURIComponent(code) + '&role=' + encodeURIComponent(role);
  };
});
</script>
<?php require_once __DIR__ . '/includes/app_shell_end.php'; ?>
