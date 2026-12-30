<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/icons.php';
if (is_logged_in()) {
    header('Location: ' . app_url('dashboard.php'));
    exit;
}
$tab = ($_GET['tab'] ?? 'login') === 'signup' ? 'signup' : 'login';
$pageTitle = 'Sign In · Sambhav';
require_once __DIR__ . '/includes/head.php';
?>
<style>
  body { background: #050810 !important; color: #F1F5F9 !important; overflow-x: hidden; }
  .auth-wrap {
    position: relative; min-height: 100vh; width: 100%;
    display: grid; grid-template-columns: 1.08fr 0.92fr; align-items: stretch;
    background:
      radial-gradient(640px 460px at 16% 24%, rgba(45,212,191,0.16), transparent 65%),
      radial-gradient(580px 440px at 84% 78%, rgba(139,92,246,0.2), transparent 65%),
      #050810;
    overflow: hidden;
  }
  #authEarth { position: fixed; inset: 0; width: 100vw; height: 100vh; pointer-events: none; z-index: 0; opacity: 0.72; }
  .auth-left {
    position: relative; z-index: 2; padding: 34px 48px;
    display: flex; flex-direction: column; justify-content: space-between;
  }
  .auth-brand img { height: 48px; width: auto; display: block; object-fit: contain; }
  .auth-hero { max-width: 500px; margin: 24px 0; }
  .auth-pill {
    display: inline-flex; align-items: center; gap: 8px; padding: 5px 14px; border-radius: 999px;
    background: rgba(45,212,191,0.1); border: 1px solid rgba(45,212,191,0.3);
    color: #5EEAD4; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase;
    margin-bottom: 18px;
  }
  .auth-h1 {
    margin: 0 0 14px; font-size: clamp(2rem, 3.6vw, 3.1rem); font-weight: 850;
    letter-spacing: -0.03em; line-height: 1.08; color: #FFFFFF;
  }
  .auth-h1 span { background: linear-gradient(90deg, #5EEAD4, #A78BFA); -webkit-background-clip: text; background-clip: text; color: transparent; }
  .auth-desc { margin: 0 0 24px; font-size: 0.98rem; color: #CBD5E1; line-height: 1.66; }
  .auth-avatar-box {
    width: 100%; max-width: 440px; height: 290px; border-radius: 22px; overflow: hidden;
    border: 1px solid rgba(45,212,191,0.28); background: #070B14;
    box-shadow: 0 24px 60px rgba(0,0,0,0.5);
  }
  .auth-avatar-box iframe { width: 100%; height: 100%; border: 0; display: block; }
  .auth-feat-row { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 18px; }
  .auth-chip {
    padding: 6px 13px; border-radius: 999px; font-size: 0.76rem; font-weight: 700;
    background: rgba(14,21,37,0.8); backdrop-filter: blur(8px);
    border: 1px solid rgba(255,255,255,0.12); color: #E2E8F0;
  }

  .auth-right {
    position: relative; z-index: 2; padding: 36px 28px;
    display: flex; align-items: center; justify-content: center;
  }
  .auth-card {
    width: 100%; max-width: 445px; padding: 32px;
    border-radius: 26px;
    background: linear-gradient(155deg, rgba(14,21,37,0.88), rgba(8,13,24,0.92));
    backdrop-filter: blur(22px); -webkit-backdrop-filter: blur(22px);
    border: 1px solid rgba(45,212,191,0.24);
    box-shadow: 0 32px 80px rgba(0,0,0,0.6), inset 0 1px 0 rgba(94,234,212,0.18);
  }
  .auth-tabs {
    display: grid; grid-template-columns: 1fr 1fr; gap: 4px; padding: 4px;
    border-radius: 999px; background: rgba(6,10,18,0.8); border: 1px solid rgba(255,255,255,0.1);
    margin-bottom: 24px;
  }
  .auth-tab {
    padding: 10px 14px; border-radius: 999px; border: 0; background: transparent;
    color: #94A3B8; font-weight: 700; font-size: 0.86rem; cursor: pointer; transition: all 0.22s ease;
  }
  .auth-tab.active {
    background: linear-gradient(135deg, #2DD4BF, #0D9488); color: #05221E;
    box-shadow: 0 4px 16px rgba(45,212,191,0.35);
  }
  .auth-field { position: relative; margin-bottom: 14px; }
  .auth-field .input, .auth-field .select {
    background: rgba(5,9,17,0.85); border-color: rgba(255,255,255,0.13); color: #F8FAFC;
    border-radius: 13px; padding: 11px 14px;
  }
  .auth-field .input:focus, .auth-field .select:focus { border-color: #2DD4BF; box-shadow: 0 0 0 3px rgba(45,212,191,0.15); }
  .pw-toggle {
    position: absolute; right: 12px; bottom: 11px; border: 0; background: transparent;
    color: #94A3B8; font-size: 0.74rem; font-weight: 700; cursor: pointer;
  }
  .pw-toggle:hover { color: #5EEAD4; }
  .auth-form-anim { animation: authIn 0.28s cubic-bezier(0.22,1,0.36,1); }
  @keyframes authIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }

  @media (max-width: 960px) {
    .auth-wrap { grid-template-columns: 1fr; }
    .auth-left { padding: 24px 24px 0; }
    .auth-avatar-box { display: none; }
    .auth-right { padding: 20px 18px 40px; }
  }
</style>

<canvas id="authEarth" aria-hidden="true"></canvas>

<div class="auth-wrap">
  <!-- Left Living Cosmic Showcase -->
  <section class="auth-left">
    <a href="<?php echo e(app_url('index.php')); ?>" class="auth-brand" aria-label="SAMBHAV Home">
      <img src="<?php echo e(app_url('assets/landing/clean/sambhav_logo_dark.png')); ?>" alt="SAMBHAV">
    </a>

    <div class="auth-hero">
      <div class="auth-pill">Everyone is connected by us</div>
      <h1 class="auth-h1">Every conversation deserves to be <span>understood.</span></h1>
      <p class="auth-desc">Sign in to access live two-way Indian Sign Language translation, inclusive video calling, guided learning modules, and cultural heritage tools.</p>

      <div class="auth-avatar-box">
        <iframe data-avatar-sync src="<?php echo e(app_url('sambhav-avatar/embed.php?bg=dark&compact=1&greeting=WELCOME')); ?>" title="ISL Sign Interpreter"></iframe>
      </div>

      <div class="auth-feat-row">
        <span class="auth-chip">Sign → Voice</span>
        <span class="auth-chip">Voice → 3D ISL</span>
        <span class="auth-chip">Video Calling</span>
        <span class="auth-chip">EN · हिन्दी</span>
      </div>
    </div>

    <div style="font-size:0.78rem;color:#64748B">© 2027 SAMBHAV · Team HacKNomads</div>
  </section>

  <!-- Right Glass Login / Sign-Up Card -->
  <section class="auth-right">
    <div class="auth-card">
      <div class="auth-tabs">
        <button type="button" class="auth-tab <?php echo $tab==='login'?'active':''; ?>" id="tabLogin">Sign In</button>
        <button type="button" class="auth-tab <?php echo $tab==='signup'?'active':''; ?>" id="tabSignup">Create Account</button>
      </div>

      <div id="authMsg" style="display:none;padding:10px 14px;border-radius:12px;background:var(--coral-soft);color:var(--coral);font-size:0.84rem;font-weight:600;margin-bottom:14px"></div>

      <!-- Login Form -->
      <form id="loginForm" class="auth-form-anim" style="display:<?php echo $tab==='login'?'block':'none'; ?>">
        <h2 style="margin:0 0 4px;font-size:1.38rem;font-weight:800;color:#FFFFFF">Welcome back</h2>
        <p style="margin:0 0 20px;font-size:0.86rem;color:#94A3B8">Continue where you left off in your workspace.</p>
        <div class="auth-field">
          <label class="label">Email Address</label>
          <input type="email" class="input" name="email" placeholder="you@example.com" required>
        </div>
        <div class="auth-field">
          <label class="label">Password</label>
          <input type="password" class="input" id="loginPw" name="password" placeholder="Enter your password" style="padding-right:58px" required>
          <button type="button" class="pw-toggle" data-pw-for="loginPw">Show</button>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;padding:12px;margin-top:6px">Sign In <?php echo ic('arrow_r', 16); ?></button>
        <div style="margin:16px 0;text-align:center;font-size:0.76rem;color:#64748B">— or explore instantly —</div>
        <button type="button" id="demoLoginBtn" class="btn btn-outline" style="width:100%;padding:11px;border-color:rgba(45,212,191,0.34);color:#5EEAD4"><?php echo ic('sparkles', 15); ?> Continue with Demo Account</button>
      </form>

      <!-- Signup Form -->
      <form id="signupForm" class="auth-form-anim" style="display:<?php echo $tab==='signup'?'block':'none'; ?>">
        <h2 style="margin:0 0 4px;font-size:1.38rem;font-weight:800;color:#FFFFFF">Join Sambhav</h2>
        <p style="margin:0 0 18px;font-size:0.86rem;color:#94A3B8">Create your personal inclusive communication profile.</p>
        <div class="auth-field">
          <label class="label">Full Name</label>
          <input type="text" class="input" name="full_name" placeholder="e.g. Ananya Das" required>
        </div>
        <div class="auth-field">
          <label class="label">Email Address</label>
          <input type="email" class="input" name="email" placeholder="you@example.com" required>
        </div>
        <div class="auth-field">
          <label class="label">Password</label>
          <input type="password" class="input" id="signupPw" name="password" minlength="6" placeholder="At least 6 characters" style="padding-right:58px" required>
          <button type="button" class="pw-toggle" data-pw-for="signupPw">Show</button>
        </div>
        <div class="grid-2" style="gap:10px;margin-bottom:18px">
          <div class="auth-field" style="margin:0">
            <label class="label">Profile Type</label>
            <select class="select" name="role_profile">
              <option value="deaf">Deaf User</option>
              <option value="hard_of_hearing">Hard of Hearing</option>
              <option value="kid_learner">Young Learner</option>
              <option value="educator">Parent / Educator</option>
              <option value="hearing_ally">Hearing Ally</option>
            </select>
          </div>
          <div class="auth-field" style="margin:0">
            <label class="label">Language</label>
            <select class="select" name="preferred_lang">
              <option value="en">English</option>
              <option value="hi">हिन्दी (Hindi)</option>
            </select>
          </div>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;padding:12px">Create Account <?php echo ic('arrow_r', 16); ?></button>
      </form>

      <div style="margin-top:20px;padding-top:16px;border-top:1px solid rgba(255,255,255,0.08);display:flex;justify-content:space-between;font-size:0.82rem;color:#94A3B8">
        <a href="<?php echo e(app_url('index.php')); ?>" style="color:#CBD5E1">← Back Home</a>
        <a href="<?php echo e(app_url('dashboard.php')); ?>" style="color:#5EEAD4;font-weight:700">Continue as Guest →</a>
      </div>
    </div>
  </section>
</div>

<script>
// Subtle ambient revolving dotted Earth behind the Login/Sign-Up screen
(function () {
  const cv = document.getElementById('authEarth');
  if (!cv) return;
  const ctx = cv.getContext('2d');
  let W = 1, H = 1, dpr = Math.min(window.devicePixelRatio || 1, 2);
  const resize = () => { W = window.innerWidth; H = window.innerHeight; cv.width = W * dpr; cv.height = H * dpr; ctx.setTransform(dpr,0,0,dpr,0,0); };
  resize(); window.addEventListener('resize', resize);
  const pts = [], g = Math.PI * (3 - Math.sqrt(5));
  for (let i = 0; i < 650; i++) {
    const y = 1 - (i / 649) * 2, r = Math.sqrt(Math.max(0, 1 - y*y)), th = g * i;
    pts.push({ x: Math.cos(th)*r, y, z: Math.sin(th)*r, v: i % 3 === 0 });
  }
  let ry = 0;
  function tick() {
    ry += 0.0024;
    ctx.clearRect(0, 0, W, H);
    const cx = W * 0.72, cy = H * 0.56, R = Math.min(W, H) * 0.44;
    const cy1 = Math.cos(ry), sy1 = Math.sin(ry);
    for (let i = 0; i < pts.length; i++) {
      const p = pts[i];
      const x1 = p.x * cy1 - p.z * sy1, z1 = p.x * sy1 + p.z * cy1;
      if (z1 < 0) continue;
      ctx.fillStyle = p.v ? 'rgba(139,92,246,' + (0.08 + z1 * 0.34).toFixed(2) + ')' : 'rgba(45,212,191,' + (0.08 + z1 * 0.36).toFixed(2) + ')';
      ctx.beginPath(); ctx.arc(cx + x1 * R, cy + p.y * R, 1.3 + z1 * 0.9, 0, Math.PI * 2); ctx.fill();
    }
    requestAnimationFrame(tick);
  }
  tick();
})();

document.addEventListener('DOMContentLoaded', () => {
  const tLog = document.getElementById('tabLogin');
  const tSig = document.getElementById('tabSignup');
  const fLog = document.getElementById('loginForm');
  const fSig = document.getElementById('signupForm');
  const msg = document.getElementById('authMsg');
  const nextTarget = <?php echo json_encode((string)($_GET['next'] ?? '')); ?>;
  const showErr = (s) => { msg.textContent = s; msg.style.display = 'block'; };

  document.querySelectorAll('[data-pw-for]').forEach(btn => {
    btn.addEventListener('click', () => {
      const inp = document.getElementById(btn.getAttribute('data-pw-for'));
      if (!inp) return;
      const show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
    });
  });

  tLog.onclick = () => { tLog.classList.add('active'); tSig.classList.remove('active'); fLog.style.display='block'; fSig.style.display='none'; msg.style.display='none'; };
  tSig.onclick = () => { tSig.classList.add('active'); tLog.classList.remove('active'); fSig.style.display='block'; fLog.style.display='none'; msg.style.display='none'; };

  fLog.onsubmit = async (e) => {
    e.preventDefault(); msg.style.display = 'none';
    const data = Object.fromEntries(new FormData(fLog).entries());
    if (nextTarget) data.next = nextTarget;
    const r = await fetch('api/auth.php?action=login', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(data) });
    const j = await r.json();
    if (j.ok) location.href = j.redirect || 'dashboard.php'; else showErr(j.error || 'Sign in failed');
  };
  fSig.onsubmit = async (e) => {
    e.preventDefault(); msg.style.display = 'none';
    const data = Object.fromEntries(new FormData(fSig).entries());
    if (nextTarget) data.next = nextTarget;
    const r = await fetch('api/auth.php?action=register', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(data) });
    const j = await r.json();
    if (j.ok) location.href = j.redirect || 'dashboard.php'; else showErr(j.error || 'Could not create account');
  };
  document.getElementById('demoLoginBtn').onclick = async () => {
    msg.style.display = 'none';
    const r = await fetch('api/auth.php?action=demo', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ next: nextTarget }) });
    const j = await r.json();
    if (j.ok) location.href = j.redirect || 'dashboard.php'; else showErr(j.error || 'Demo sign in unavailable');
  };
});
</script>
<?php require_once __DIR__ . '/includes/global_widgets.php'; ?>
