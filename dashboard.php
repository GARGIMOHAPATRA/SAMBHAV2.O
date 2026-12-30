<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/content_data.php';
$activeNav = 'dashboard';
$pageHeading = 'Overview';
$pageTitle = 'Overview · Sambhav';
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/app_shell_start.php';

$u = current_user();
$firstName = explode(' ', $u['full_name'] ?? 'Guest')[0];
$totalMods = count(sambhav_learning_modules());
$doneMods = 0;
$recentCalls = 0;
if ($u && ($pdo = sambhav_db('sambhav_platform'))) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM learning_progress WHERE user_id = ? AND completed = 1");
        $stmt->execute([(int)$u['id']]);
        $doneMods = (int)$stmt->fetchColumn();
        $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM call_history WHERE user_id = ?");
        $stmt2->execute([(int)$u['id']]);
        $recentCalls = (int)$stmt2->fetchColumn();
    } catch (Throwable $e) {}
}
$pct = (int)round(($doneMods / max(1, $totalMods)) * 100);
$news = array_slice(sambhav_news_articles(), 0, 3);
?>
<style>
  /* Cosmic Revolving 3D Earth Hero with Connected Real-Face Teardrop Map Pins */
  .earth-hero {
    position: relative; border-radius: 26px; overflow: hidden;
    min-height: 490px; margin-bottom: 20px;
    background:
      radial-gradient(560px 440px at 50% 50%, rgba(45, 212, 191, 0.16), transparent 68%),
      radial-gradient(460px 360px at 82% 24%, rgba(139, 92, 246, 0.18), transparent 65%),
      radial-gradient(420px 340px at 14% 78%, rgba(20, 184, 166, 0.12), transparent 65%),
      #050810;
    border: 1px solid rgba(45, 212, 191, 0.24);
    box-shadow: 0 28px 68px rgba(0, 0, 0, 0.52);
    display: grid; grid-template-columns: minmax(250px, 325px) minmax(360px, 1fr) 252px;
    gap: 14px; align-items: center;
    padding: 24px 26px;
  }
  .eh-grid-bg {
    position: absolute; inset: 0; pointer-events: none; z-index: 0;
    background-image: linear-gradient(rgba(255,255,255,0.025) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(255,255,255,0.025) 1px, transparent 1px);
    background-size: 36px 36px;
    mask-image: radial-gradient(circle at 50% 50%, #000 50%, transparent 96%);
  }

  /* Left Text Column */
  .eh-left {
    position: relative; z-index: 6; display: flex; flex-direction: column;
    justify-content: space-between; gap: 18px; min-height: 410px;
  }
  .eh-eyebrow {
    display: inline-flex; align-items: center; gap: 8px; padding: 5px 13px; border-radius: 999px;
    background: rgba(10, 18, 32, 0.8); border: 1px solid rgba(45, 212, 191, 0.34);
    backdrop-filter: blur(10px); color: #5EEAD4; font-size: 0.7rem; font-weight: 700;
    letter-spacing: 0.08em; text-transform: uppercase; align-self: flex-start; margin-bottom: 12px;
  }
  .eh-eyebrow i { width: 7px; height: 7px; border-radius: 50%; background: #34D399; box-shadow: 0 0 10px #34D399; }
  .eh-title {
    margin: 0 0 10px; font-size: clamp(1.75rem, 2.75vw, 2.42rem); font-weight: 850;
    letter-spacing: -0.03em; line-height: 1.07; color: #FFFFFF;
  }
  .eh-title span {
    background: linear-gradient(90deg, #5EEAD4, #A78BFA);
    -webkit-background-clip: text; background-clip: text; color: transparent;
  }
  .eh-sub { margin: 0; font-size: 0.9rem; color: #CBD5E1; line-height: 1.56; }

  .eh-stats {
    display: grid; grid-template-columns: repeat(3, auto); gap: 16px;
    padding-top: 14px; border-top: 1px solid rgba(255,255,255,0.09);
  }
  .eh-stat strong { display: block; font-size: 1.32rem; font-weight: 850; color: #FFFFFF; line-height: 1.08; }
  .eh-stat span { font-size: 0.67rem; color: #94A3B8; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; }

  .eh-live-bar {
    display: flex; align-items: center; gap: 10px; padding: 9px 13px; border-radius: 14px;
    background: rgba(12, 20, 35, 0.78); border: 1px solid rgba(255,255,255,0.1);
    font-size: 0.78rem; color: #CBD5E1;
  }
  .eh-mini-stack { display: flex; flex-shrink: 0; }
  .eh-mini-stack img {
    width: 24px; height: 24px; border-radius: 50%; object-fit: cover; object-position: center 20%;
    border: 2px solid #060A12; margin-left: -8px;
  }
  .eh-mini-stack img:first-child { margin-left: 0; }

  /* Center Unobstructed Revolving Earth + Real-Face Teardrop Pins Stage */
  .globe-stage {
    position: relative; width: 100%; height: 450px; z-index: 3;
    user-select: none; touch-action: none;
  }
  #earthCanvas {
    position: absolute; inset: 0; width: 100%; height: 100%;
    display: block; cursor: grab; z-index: 1;
  }
  #earthCanvas:active { cursor: grabbing; }
  .globe-pins-layer {
    position: absolute; inset: 0; pointer-events: none; z-index: 3; overflow: visible;
  }
  .globe-hint {
    position: absolute; bottom: 4px; left: 50%; transform: translateX(-50%);
    padding: 4px 12px; border-radius: 999px; font-size: 0.69rem; font-weight: 600;
    color: rgba(203, 213, 225, 0.78); background: rgba(6, 10, 18, 0.72);
    border: 1px solid rgba(255,255,255,0.09); backdrop-filter: blur(8px);
    pointer-events: none; white-space: nowrap; z-index: 5;
  }

  /* Teardrop Real-Face Map Pin Marker (echoing reference design!) */
  .g-pin {
    position: absolute; left: 0; top: 0;
    transform-origin: center bottom;
    display: flex; flex-direction: column; align-items: center;
    pointer-events: auto; cursor: pointer;
    will-change: transform, opacity;
    text-decoration: none;
    transition: filter 0.2s ease;
  }
  .g-pin-drop {
    position: relative; width: 46px; height: 46px; border-radius: 50%;
    padding: 3px; background: var(--pin-c, #2DD4BF);
    box-shadow: 0 8px 22px rgba(0, 0, 0, 0.55), 0 0 14px var(--pin-glow, rgba(45,212,191,0.45));
    transition: transform 0.22s ease, box-shadow 0.22s ease;
  }
  .g-pin-drop::after {
    content: ""; position: absolute; left: 50%; bottom: -8px;
    transform: translateX(-50%);
    width: 0; height: 0;
    border-left: 7px solid transparent;
    border-right: 7px solid transparent;
    border-top: 10px solid var(--pin-c, #2DD4BF);
  }
  .g-pin-drop img {
    width: 100%; height: 100%; border-radius: 50%;
    object-fit: cover; object-position: center 20%;
    border: 2px solid #FFFFFF; display: block; background: #0E1525;
  }
  .g-pin-status {
    position: absolute; top: 1px; right: 1px; width: 11px; height: 11px;
    border-radius: 50%; background: #34D399; border: 2px solid #060A12;
    box-shadow: 0 0 8px rgba(52, 211, 153, 0.85);
  }
  .g-pin-name {
    margin-top: 10px; padding: 2px 8px; border-radius: 999px;
    background: rgba(6, 10, 18, 0.9); border: 1px solid rgba(255,255,255,0.18);
    backdrop-filter: blur(8px);
    color: #F8FAFC; font-size: 0.67rem; font-weight: 700; letter-spacing: 0.01em;
    white-space: nowrap; box-shadow: 0 4px 12px rgba(0,0,0,0.5);
    display: inline-flex; align-items: center; gap: 4px;
    transition: background 0.2s, border-color 0.2s;
  }
  .g-pin-city { display: none; font-weight: 500; color: #94A3B8; }
  .g-pin:hover .g-pin-drop, .g-pin.is-active .g-pin-drop {
    transform: scale(1.16) translateY(-3px);
    box-shadow: 0 12px 28px rgba(0,0,0,0.7), 0 0 22px var(--pin-glow, rgba(45,212,191,0.75));
  }
  .g-pin:hover .g-pin-name, .g-pin.is-active .g-pin-name {
    background: rgba(12, 22, 38, 0.97); border-color: var(--pin-c, #2DD4BF);
  }
  .g-pin:hover .g-pin-city, .g-pin.is-active .g-pin-city { display: inline; }

  /* Selected User Mini Card inside Globe Stage */
  .globe-profile-pop {
    position: absolute; top: 8px; left: 50%; transform: translateX(-50%);
    z-index: 9; display: none; align-items: center; gap: 10px;
    padding: 7px 12px 7px 7px; border-radius: 999px;
    background: rgba(10, 17, 30, 0.92); backdrop-filter: blur(14px);
    border: 1px solid rgba(45, 212, 191, 0.42);
    box-shadow: 0 14px 36px rgba(0,0,0,0.6);
    white-space: nowrap;
  }
  .globe-profile-pop.open { display: inline-flex; animation: popFade 0.2s ease; }
  @keyframes popFade { from { opacity: 0; transform: translateX(-50%) translateY(-5px); } to { opacity: 1; transform: translateX(-50%) translateY(0); } }
  .globe-profile-pop img {
    width: 30px; height: 30px; border-radius: 50%; object-fit: cover; object-position: center 20%;
    border: 2px solid #2DD4BF;
  }
  .globe-profile-pop button {
    border: 0; background: transparent; color: #94A3B8; font-size: 0.9rem; cursor: pointer; padding: 0 2px;
  }

  /* Right Glass Spotlight Card */
  .eh-glass {
    position: relative; z-index: 6; align-self: center;
    padding: 18px; border-radius: 22px;
    background: linear-gradient(155deg, rgba(45, 212, 191, 0.16), rgba(139, 92, 246, 0.19) 55%, rgba(10, 16, 29, 0.92));
    backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px);
    border: 1px solid rgba(255, 255, 255, 0.16);
    box-shadow: 0 22px 52px rgba(0, 0, 0, 0.5);
    display: flex; flex-direction: column; gap: 13px;
  }
  .eh-glass-btn {
    width: 100%; padding: 11px 14px; border-radius: 999px; border: 0;
    background: #F8FAFC; color: #060A12; font-weight: 800; font-size: 0.85rem;
    text-align: center; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    transition: transform 0.2s, background 0.2s;
  }
  .eh-glass-btn:hover { transform: translateY(-2px); background: #5EEAD4; }

  /* Quick Access Pills Strip Below Hero */
  .eh-orbit-pills {
    display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 22px;
  }
  .orb-pill {
    display: inline-flex; align-items: center; gap: 9px;
    padding: 8px 15px 8px 9px; border-radius: 999px;
    background: var(--bg-card); border: 1px solid var(--border); color: var(--text);
    font-size: 0.82rem; font-weight: 700; text-decoration: none;
    transition: transform 0.22s var(--ease), border-color 0.22s, background 0.22s;
  }
  .orb-pill:hover { border-color: var(--teal); transform: translateY(-2px); }
  .orb-ic {
    width: 26px; height: 26px; border-radius: 50%;
    background: rgba(45, 212, 191, 0.16); color: var(--teal);
    display: grid; place-items: center;
  }
  .orb-pill.v .orb-ic { background: rgba(139, 92, 246, 0.18); color: var(--violet); }
  .orb-tag {
    font-size: 0.65rem; font-weight: 800; padding: 2px 7px; border-radius: 999px;
    background: rgba(45, 212, 191, 0.14); color: var(--teal); letter-spacing: 0.04em;
  }
  .orb-pill.v .orb-tag { background: rgba(139, 92, 246, 0.16); color: var(--violet); }

  @media (max-width: 1180px) {
    .earth-hero { grid-template-columns: 1fr; padding: 22px; gap: 18px; }
    .eh-left { min-height: auto; }
    .globe-stage { height: 420px; }
  }
  @media (max-width: 600px) {
    .globe-stage { height: 340px; }
    .g-pin-drop { width: 38px; height: 38px; }
  }
</style>

<!-- REVOLVING 3D EARTH WITH CONNECTED REAL-FACE PINS ("Everyone is connected by us") -->
<section class="earth-hero">
  <div class="eh-grid-bg"></div>

  <div class="eh-left">
    <div>
      <div class="eh-eyebrow"><i></i> Connected Worldwide</div>
      <h1 class="eh-title">Everyone is <span>connected by us.</span></h1>
      <p class="eh-sub">Welcome back, <?php echo e($firstName); ?>. Real people signing, speaking, and staying connected across cities and borders in one shared workspace.</p>
    </div>

    <div class="eh-live-bar">
      <div class="eh-mini-stack">
        <img src="<?php echo e(app_url('assets/img/community_faces/face_01.jpg')); ?>" alt="">
        <img src="<?php echo e(app_url('assets/img/community_faces/face_02.jpg')); ?>" alt="">
        <img src="<?php echo e(app_url('assets/img/community_faces/face_03.jpg')); ?>" alt="">
        <img src="<?php echo e(app_url('assets/img/community_faces/face_06.jpg')); ?>" alt="">
      </div>
      <span><strong style="color:#FFFFFF">12 people</strong> pinned across the globe</span>
    </div>

    <div class="eh-stats">
      <div class="eh-stat"><strong><?php echo $doneMods; ?> / <?php echo $totalMods; ?></strong><span>Modules Done</span></div>
      <div class="eh-stat"><strong><?php echo $recentCalls; ?></strong><span>Calls Logged</span></div>
      <div class="eh-stat"><strong>2</strong><span>Languages</span></div>
    </div>
  </div>

  <!-- Center Full 3D Revolving Earth + Real-Face Teardrop Pins -->
  <div class="globe-stage" id="globeStage">
    <canvas id="earthCanvas" aria-label="Revolving 3D Earth showing connected users"></canvas>
    <div class="globe-pins-layer" id="globePins" aria-label="Connected users around the world"></div>
    <div class="globe-profile-pop" id="globePop">
      <img id="popImg" src="" alt="">
      <div style="line-height:1.25">
        <strong id="popName" style="font-size:0.8rem;color:#FFFFFF;display:block"></strong>
        <span id="popCity" style="font-size:0.68rem;color:#94A3B8"></span>
      </div>
      <a href="<?php echo e(app_url('connect.php')); ?>" class="pill pill-teal" style="text-decoration:none;font-size:0.67rem;padding:4px 9px">Connect</a>
      <button type="button" id="popClose" aria-label="Close">×</button>
    </div>
    <div class="globe-hint">Drag to spin · Hover any pin to trace connections</div>
  </div>

  <!-- Right Floating Glass Action Card -->
  <aside class="eh-glass">
    <div style="display:flex;align-items:center;gap:11px">
      <div style="width:42px;height:42px;border-radius:13px;background:linear-gradient(135deg,#2DD4BF,#7C3AED);display:grid;place-items:center;color:#05221E;flex-shrink:0"><?php echo ic('hand', 19); ?></div>
      <div>
        <div style="font-weight:800;font-size:0.94rem;color:#FFFFFF">Quick Workspace</div>
        <div style="font-size:0.73rem;color:rgba(241,245,249,0.78)">Jump into a live session</div>
      </div>
    </div>
    <div style="padding:12px;border-radius:14px;background:rgba(6,10,18,0.62);border:1px solid rgba(255,255,255,0.1)">
      <div style="display:flex;justify-content:space-between;font-size:0.75rem;color:#CBD5E1;font-weight:600;margin-bottom:7px">
        <span>Learning Progress</span><span style="color:#5EEAD4"><?php echo $pct; ?>%</span>
      </div>
      <div class="progress-track" style="height:7px"><div class="progress-fill" style="width:<?php echo $pct; ?>%"></div></div>
    </div>
    <a href="<?php echo e(app_url('translate.php')); ?>" class="eh-glass-btn">Open Translator <?php echo ic('arrow_r', 15); ?></a>
    <a href="<?php echo e(app_url('connect.php')); ?>" class="btn btn-sm btn-outline" style="width:100%;border-color:rgba(255,255,255,0.22);color:#F8FAFC;background:rgba(6,10,18,0.48)"><?php echo ic('video', 14); ?> Start Video Call</a>
  </aside>
</section>

<!-- Quick Feature Pills -->
<nav class="eh-orbit-pills" aria-label="Workspace shortcuts">
  <a href="<?php echo e(app_url('translate.php')); ?>" class="orb-pill">
    <span class="orb-ic"><?php echo ic('translate', 14); ?></span>
    <span>Translate</span>
    <span class="orb-tag">2-Way</span>
  </a>
  <a href="<?php echo e(app_url('connect.php')); ?>" class="orb-pill v">
    <span class="orb-ic"><?php echo ic('video', 14); ?></span>
    <span>Video Call</span>
    <span class="orb-tag">Live</span>
  </a>
  <a href="<?php echo e(app_url('learn.php')); ?>" class="orb-pill">
    <span class="orb-ic"><?php echo ic('book', 14); ?></span>
    <span>Learn ISL</span>
    <span class="orb-tag"><?php echo $totalMods; ?> Modules</span>
  </a>
  <a href="<?php echo e(app_url('cultural.php')); ?>" class="orb-pill v">
    <span class="orb-ic"><?php echo ic('flag', 14); ?></span>
    <span>Cultural</span>
    <span class="orb-tag">Heritage</span>
  </a>
  <a href="<?php echo e(app_url('dictionary.php')); ?>" class="orb-pill">
    <span class="orb-ic"><?php echo ic('dict', 14); ?></span>
    <span>Dictionary</span>
    <span class="orb-tag">A–Z</span>
  </a>
</nav>

<!-- ALL EXISTING WORKSPACE ELEMENTS PRESERVED BELOW -->
<div class="grid-2" style="grid-template-columns:1.55fr 0.85fr;align-items:start;gap:22px">
  <div>
    <div class="grid-2" style="gap:18px">
      <a href="<?php echo e(app_url('translate.php')); ?>" class="card card-hover media-card">
        <div class="media-card-img">
          <img src="<?php echo e(app_url('assets/img/ui/dash_translate.jpg')); ?>" alt="Live Translation">
        </div>
        <div class="media-card-body">
          <span class="pill pill-teal" style="align-self:flex-start">Two-Way</span>
          <h3 style="margin:0;font-size:1.1rem;font-weight:750">Live Translation</h3>
          <p style="margin:0;font-size:0.86rem;color:var(--text-muted);flex:1;line-height:1.52">Sign in front of your camera for instant speech and text, or speak to view live 3D sign language.</p>
          <span style="font-size:0.83rem;font-weight:700;color:var(--teal)">Open Translator →</span>
        </div>
      </a>

      <a href="<?php echo e(app_url('connect.php')); ?>" class="card card-hover media-card">
        <div class="media-card-img">
          <img src="<?php echo e(app_url('assets/img/ui/dash_connect.jpg')); ?>" alt="Video Calling">
        </div>
        <div class="media-card-body">
          <span class="pill pill-violet" style="align-self:flex-start">Video Call</span>
          <h3 style="margin:0;font-size:1.1rem;font-weight:750">Accessible Video Calls</h3>
          <p style="margin:0;font-size:0.86rem;color:var(--text-muted);flex:1;line-height:1.52">Create or join a private video room with live captions, spoken output, and real-time signing.</p>
          <span style="font-size:0.83rem;font-weight:700;color:var(--violet)">Open Lobby →</span>
        </div>
      </a>

      <a href="<?php echo e(app_url('learn.php')); ?>" class="card card-hover media-card">
        <div class="media-card-img">
          <img src="<?php echo e(app_url('assets/img/ui/dash_learn.jpg')); ?>" alt="Learning Portal">
        </div>
        <div class="media-card-body">
          <span class="pill pill-teal" style="align-self:flex-start"><?php echo $totalMods; ?> Modules</span>
          <h3 style="margin:0;font-size:1.1rem;font-weight:750">Learn ISL</h3>
          <p style="margin:0;font-size:0.86rem;color:var(--text-muted);flex:1;line-height:1.52">Practice greetings, fingerspelling, daily words, and full conversations step by step.</p>
          <span style="font-size:0.83rem;font-weight:700;color:var(--teal)"><?php echo $doneMods > 0 ? $doneMods . ' of ' . $totalMods . ' completed →' : 'Start Learning →'; ?></span>
        </div>
      </a>

      <a href="<?php echo e(app_url('cultural.php')); ?>" class="card card-hover media-card">
        <div class="media-card-img">
          <img src="<?php echo e(app_url('assets/img/ui/cultural_anthem.jpg')); ?>" alt="Cultural ISL">
        </div>
        <div class="media-card-body">
          <span class="pill pill-violet" style="align-self:flex-start">Heritage</span>
          <h3 style="margin:0;font-size:1.1rem;font-weight:750">Cultural ISL</h3>
          <p style="margin:0;font-size:0.86rem;color:var(--text-muted);flex:1;line-height:1.52">Experience the National Anthem, National Song, Preamble, and School Pledge in ISL.</p>
          <span style="font-size:0.83rem;font-weight:700;color:var(--violet)">Explore Collection →</span>
        </div>
      </a>
    </div>

    <div class="grid-2" style="margin-top:18px;gap:14px">
      <a href="<?php echo e(app_url('dictionary.php')); ?>" class="card card-hover" style="padding:15px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px">
        <div style="display:flex;align-items:center;gap:12px">
          <span class="brand-mark" style="background:var(--teal-soft);color:var(--teal)"><?php echo ic('dict', 18); ?></span>
          <div>
            <strong style="display:block;font-size:0.93rem">Sign Dictionary</strong>
            <span style="font-size:0.78rem;color:var(--text-muted)">Browse words, phrases &amp; A–Z</span>
          </div>
        </div>
        <?php echo ic('arrow_r', 15); ?>
      </a>
      <a href="<?php echo e(app_url('profile.php')); ?>" class="card card-hover" style="padding:15px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px">
        <div style="display:flex;align-items:center;gap:12px">
          <span class="brand-mark" style="background:var(--violet-soft);color:var(--violet)"><?php echo ic('user', 18); ?></span>
          <div>
            <strong style="display:block;font-size:0.93rem">Profile &amp; Settings</strong>
            <span style="font-size:0.78rem;color:var(--text-muted)">Language, photo &amp; preferences</span>
          </div>
        </div>
        <?php echo ic('arrow_r', 15); ?>
      </a>
    </div>
  </div>

  <!-- Right News Digest -->
  <div class="card" style="padding:20px">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
      <h2 style="margin:0;font-size:1.02rem;font-weight:750">Latest Updates</h2>
      <a href="<?php echo e(app_url('news.php')); ?>" style="font-size:0.8rem;font-weight:700;color:var(--teal)">View all</a>
    </div>
    <div style="display:flex;flex-direction:column;gap:12px">
      <?php foreach ($news as $n): ?>
        <a href="<?php echo e(app_url('news.php?article=' . $n['id'])); ?>" class="card card-soft card-hover" style="padding:11px;display:flex;gap:12px;align-items:center">
          <img src="<?php echo e(app_url($n['img'])); ?>" alt="" style="width:72px;height:58px;border-radius:10px;object-fit:cover;flex-shrink:0">
          <div style="min-width:0">
            <span style="font-size:0.66rem;font-weight:700;color:var(--teal);text-transform:uppercase;letter-spacing:0.06em"><?php echo e($n['category']); ?></span>
            <div style="font-weight:700;font-size:0.84rem;line-height:1.32;margin-top:2px"><?php echo e($n['title']); ?></div>
            <div style="font-size:0.71rem;color:var(--text-soft);margin-top:2px"><?php echo e($n['date']); ?></div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Pure Offline 60 FPS Revolving 3D Earth + Real Continent Polygons + 12 Real-Face Teardrop Map Pins -->
<script>
(function () {
  const stage = document.getElementById('globeStage');
  const cv = document.getElementById('earthCanvas');
  const pinsLayer = document.getElementById('globePins');
  const pop = document.getElementById('globePop');
  const popImg = document.getElementById('popImg');
  const popName = document.getElementById('popName');
  const popCity = document.getElementById('popCity');
  const popClose = document.getElementById('popClose');
  if (!stage || !cv || !pinsLayer) return;

  const ctx = cv.getContext('2d');
  const baseUrl = <?php echo json_encode(app_url('assets/img/community_faces/')); ?>;

  // 12 completely distinct real human portraits anchored around Earth with pin colors (spaced for zero label overlap)
  const USERS = [
    { id: 0,  name: 'Ananya',   city: 'Odisha, India',    lat:  20, lon:   94, img: 'face_01.jpg', color: '#2DD4BF', glow: 'rgba(45,212,191,0.55)' },
    { id: 1,  name: 'Aarav',    city: 'New Delhi, India', lat:  46, lon:   78, img: 'face_04.jpg', color: '#FBBF24', glow: 'rgba(251,191,36,0.52)' },
    { id: 2,  name: 'Kavya',    city: 'Kochi, India',     lat:  -8, lon:   70, img: 'face_09.jpg', color: '#34D399', glow: 'rgba(52,211,153,0.52)' },
    { id: 3,  name: 'Tariq',    city: 'Dubai, UAE',       lat:  25, lon:   42, img: 'face_10.jpg', color: '#38BDF8', glow: 'rgba(56,189,248,0.52)' },
    { id: 4,  name: 'Kwame',    city: 'Nairobi, Kenya',   lat: -16, lon:   26, img: 'face_07.jpg', color: '#FBBF24', glow: 'rgba(251,191,36,0.52)' },
    { id: 5,  name: 'Elena',    city: 'London, UK',       lat:  54, lon:   -4, img: 'face_08.jpg', color: '#F43F5E', glow: 'rgba(244,63,94,0.52)' },
    { id: 6,  name: 'Sofia',    city: 'Madrid, Spain',    lat:  24, lon:  -22, img: 'face_11.jpg', color: '#A78BFA', glow: 'rgba(167,139,250,0.55)' },
    { id: 7,  name: 'Prakash',  city: 'Singapore',        lat:   0, lon:  120, img: 'face_05.jpg', color: '#38BDF8', glow: 'rgba(56,189,248,0.52)' },
    { id: 8,  name: 'Yuki',     city: 'Tokyo, Japan',     lat:  38, lon:  142, img: 'face_06.jpg', color: '#2DD4BF', glow: 'rgba(45,212,191,0.55)' },
    { id: 9,  name: 'Margaret', city: 'Sydney, Australia',lat: -30, lon:  150, img: 'face_12.jpg', color: '#34D399', glow: 'rgba(52,211,153,0.52)' },
    { id: 10, name: 'Rohan',    city: 'Toronto, Canada',  lat:  44, lon:  -78, img: 'face_02.jpg', color: '#8B5CF6', glow: 'rgba(139,92,246,0.55)' },
    { id: 11, name: 'Priya',    city: 'São Paulo, Brazil',lat: -20, lon:  -48, img: 'face_03.jpg', color: '#F43F5E', glow: 'rgba(244,63,94,0.52)' },
  ];

  // Network edges connecting users across continents (matching dashed arcs in reference!)
  const EDGES = [
    [0,1],[0,2],[0,3],[0,7],[0,8],
    [1,3],[1,5],[1,8],
    [2,4],[2,7],
    [3,4],[3,5],[3,6],
    [4,6],[4,11],
    [5,6],[5,10],
    [6,10],[6,11],
    [7,8],[7,9],
    [8,9],[8,10],
    [9,11],[10,11]
  ];

  // Simplified real-world continent outlines [lon, lat] so Earth is unmistakably recognizable offline
  const CONTINENTS = [
    // North America
    [[-168,66],[-150,70],[-125,70],[-95,70],[-78,62],[-64,60],[-55,48],[-66,44],[-76,35],[-81,25],[-84,30],[-97,26],[-96,19],[-88,21],[-83,10],[-78,8],[-84,12],[-94,16],[-105,20],[-112,30],[-117,33],[-124,42],[-125,49],[-136,57],[-152,60],[-165,61]],
    // Greenland
    [[-45,60],[-24,70],[-18,80],[-48,83],[-68,78],[-56,66]],
    // South America
    [[-78,10],[-68,12],[-52,4],[-35,-6],[-38,-14],[-42,-23],[-52,-34],[-62,-42],[-67,-55],[-74,-48],[-72,-30],[-71,-18],[-81,-5],[-78,4]],
    // Europe
    [[-9,37],[-9,43],[-2,43],[2,51],[8,54],[10,58],[5,61],[14,68],[28,70],[42,66],[44,56],[36,48],[28,42],[24,38],[16,40],[12,44],[5,43],[0,38],[-5,36]],
    // UK
    [[-6,50],[2,51],[1,55],[-3,58],[-6,57],[-5,52]],
    // Africa
    [[-17,15],[-12,28],[-6,35],[10,37],[25,32],[33,31],[43,12],[51,12],[42,-2],[40,-15],[34,-26],[26,-34],[18,-34],[14,-20],[12,-6],[9,4],[0,5],[-8,5],[-15,11]],
    // Madagascar
    [[44,-25],[47,-14],[50,-16],[47,-24]],
    // Asia + India
    [[28,42],[36,48],[44,56],[42,66],[60,72],[90,74],[125,72],[158,68],[172,64],[160,55],[142,54],[136,46],[128,36],[122,40],[120,30],[114,22],[108,20],[103,10],[100,4],[98,16],[90,22],[85,18],[80,8],[72,18],[68,24],[62,25],[56,26],[48,29],[36,36],[32,36]],
    // Japan
    [[130,31],[136,34],[141,38],[144,44],[140,42],[134,36]],
    // Indonesia
    [[96,5],[105,-6],[118,-8],[126,-6],[114,-2],[102,0]],
    // Australia
    [[114,-22],[122,-16],[134,-12],[142,-11],[148,-20],[153,-28],[150,-37],[140,-38],[128,-33],[115,-34],[113,-27]]
  ];

  // Pre-rasterize real continent silhouettes ONCE offline so continents render razor-sharp with zero fold artifacts
  const maskCv = document.createElement('canvas');
  maskCv.width = 360; maskCv.height = 180;
  const mctx = maskCv.getContext('2d');
  mctx.fillStyle = '#000'; mctx.fillRect(0, 0, 360, 180);
  mctx.fillStyle = '#fff';
  CONTINENTS.forEach(ring => {
    mctx.beginPath();
    ring.forEach(([lon, lat], idx) => {
      const mx = lon + 180, my = 90 - lat;
      if (idx === 0) mctx.moveTo(mx, my); else mctx.lineTo(mx, my);
    });
    mctx.closePath(); mctx.fill();
  });
  const maskData = mctx.getImageData(0, 0, 360, 180).data;

  // High-density Fibonacci sphere surface dots tagged as land vs ocean
  const DOTS = [];
  const golden = Math.PI * (3 - Math.sqrt(5));
  const DOT_COUNT = 2800;
  for (let i = 0; i < DOT_COUNT; i++) {
    const y = 1 - (i / (DOT_COUNT - 1)) * 2;
    const rad = Math.sqrt(Math.max(0, 1 - y * y));
    const th = golden * i;
    const x = Math.cos(th) * rad;
    const z = Math.sin(th) * rad;
    const lat = -Math.asin(y) * (180 / Math.PI);
    const lon = Math.atan2(x, z) * (180 / Math.PI);
    const px = Math.min(359, Math.max(0, Math.floor(lon + 180)));
    const py = Math.min(179, Math.max(0, Math.floor(90 - lat)));
    const isLand = maskData[(py * 360 + px) * 4] > 120;
    DOTS.push({ x, y: -Math.sin(lat * (Math.PI / 180)), z, isLand, tint: (px % 5 === 0) });
  }

  const deg = Math.PI / 180;
  function llToVec(lat, lon) {
    const la = lat * deg, lo = lon * deg;
    return {
      x: Math.cos(la) * Math.sin(lo),
      y: -Math.sin(la),
      z: Math.cos(la) * Math.cos(lo)
    };
  }
  USERS.forEach(u => { u.vec = llToVec(u.lat, u.lon); });

  // Build crisp DOM teardrop map-pin elements
  const pinEls = USERS.map(u => {
    const el = document.createElement('div');
    el.className = 'g-pin';
    el.style.setProperty('--pin-c', u.color);
    el.style.setProperty('--pin-glow', u.glow);
    el.innerHTML = `
      <div class="g-pin-drop">
        <img src="${baseUrl + u.img}" alt="${u.name}" loading="eager" draggable="false">
        <span class="g-pin-status"></span>
      </div>
      <div class="g-pin-name">${u.name}<span class="g-pin-city"> · ${u.city}</span></div>
    `;
    el.addEventListener('pointerenter', () => { hoveredId = u.id; });
    el.addEventListener('pointerleave', () => { if (hoveredId === u.id) hoveredId = -1; });
    el.addEventListener('click', (e) => {
      e.stopPropagation();
      selectedId = u.id;
      popImg.src = baseUrl + u.img;
      popImg.style.borderColor = u.color;
      popName.textContent = u.name;
      popCity.textContent = u.city + ' · Connected';
      pop.classList.add('open');
    });
    pinsLayer.appendChild(el);
    return el;
  });
  if (popClose) popClose.addEventListener('click', () => { pop.classList.remove('open'); selectedId = -1; });

  let W = 1, H = 1, dpr = Math.min(window.devicePixelRatio || 1, 2);
  function resize() {
    const r = stage.getBoundingClientRect();
    W = Math.max(1, r.width); H = Math.max(1, r.height);
    cv.width = W * dpr; cv.height = H * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  }
  resize();
  window.addEventListener('resize', resize);

  // Start facing India, Middle East, Africa & Europe immediately!
  let rotY = -68 * deg;
  let rotX = 16 * deg;
  let velY = 0;
  let drag = false, lastX = 0, lastY = 0;
  let hoveredId = -1, selectedId = -1;

  cv.addEventListener('pointerdown', (e) => { drag = true; lastX = e.clientX; lastY = e.clientY; velY = 0; });
  window.addEventListener('pointerup', () => { drag = false; });
  window.addEventListener('pointermove', (e) => {
    if (!drag) return;
    const dx = e.clientX - lastX;
    const dy = e.clientY - lastY;
    rotY += dx * 0.007;
    velY = dx * 0.004;
    rotX = Math.max(-0.55, Math.min(0.68, rotX + dy * 0.005));
    lastX = e.clientX; lastY = e.clientY;
  });

  function proj(v, cx, cy, R) {
    const cy1 = Math.cos(rotY), sy1 = Math.sin(rotY);
    const x1 = v.x * cy1 + v.z * sy1;
    const z1 = -v.x * sy1 + v.z * cy1;
    const cx1 = Math.cos(rotX), sx1 = Math.sin(rotX);
    const y2 = v.y * cx1 - z1 * sx1;
    const z2 = v.y * sx1 + z1 * cx1;
    return { px: cx + x1 * R, py: cy + y2 * R, pz: z2 };
  }

  let t = 0;
  function frame() {
    t += 0.016;
    if (!drag) {
      const targetSpeed = (hoveredId >= 0) ? 0.0005 : 0.0038; // Gentle slow-down on hover to trace lines
      velY *= 0.92;
      rotY += velY + targetSpeed;
    }

    ctx.clearRect(0, 0, W, H);
    const cx = W * 0.5;
    const cy = H * 0.5;
    const R = Math.min(W * 0.41, H * 0.41);

    // Outer luminous teal-violet atmosphere glow
    const halo = ctx.createRadialGradient(cx, cy, R * 0.86, cx, cy, R * 1.24);
    halo.addColorStop(0, 'rgba(45, 212, 191, 0.28)');
    halo.addColorStop(0.55, 'rgba(139, 92, 246, 0.16)');
    halo.addColorStop(1, 'rgba(5, 8, 16, 0)');
    ctx.fillStyle = halo;
    ctx.beginPath(); ctx.arc(cx, cy, R * 1.24, 0, Math.PI * 2); ctx.fill();

    // Sphere ocean body with 3D directional lighting
    const ocean = ctx.createRadialGradient(cx - R * 0.34, cy - R * 0.34, R * 0.06, cx, cy, R);
    ocean.addColorStop(0, '#14334C');
    ocean.addColorStop(0.55, '#0B182C');
    ocean.addColorStop(1, '#070E1D');
    ctx.fillStyle = ocean;
    ctx.beginPath(); ctx.arc(cx, cy, R, 0, Math.PI * 2); ctx.fill();

    // Clip interior details strictly to globe disk
    ctx.save();
    ctx.beginPath(); ctx.arc(cx, cy, R, 0, Math.PI * 2); ctx.clip();

    // Subtle latitude & longitude grid rings
    ctx.lineWidth = 0.65;
    ctx.strokeStyle = 'rgba(45, 212, 191, 0.09)';
    for (let lat = -60; lat <= 60; lat += 30) {
      ctx.beginPath();
      let started = false;
      for (let lon = -180; lon <= 180; lon += 6) {
        const p = proj(llToVec(lat, lon), cx, cy, R);
        if (p.pz > 0) { if (!started) { ctx.moveTo(p.px, p.py); started = true; } else ctx.lineTo(p.px, p.py); }
        else started = false;
      }
      ctx.stroke();
    }
    for (let lon = -180; lon < 180; lon += 30) {
      ctx.beginPath();
      let started = false;
      for (let lat = -90; lat <= 90; lat += 6) {
        const p = proj(llToVec(lat, lon), cx, cy, R);
        if (p.pz > 0) { if (!started) { ctx.moveTo(p.px, p.py); started = true; } else ctx.lineTo(p.px, p.py); }
        else started = false;
      }
      ctx.stroke();
    }

    // Crisp front-only real continent dot-map + subtle coastline outlines (zero wrap/fold artifacts!)
    for (let i = 0; i < DOTS.length; i++) {
      const d = DOTS[i];
      const p = proj(d, cx, cy, R);
      if (p.pz <= 0) continue;
      if (d.isLand) {
        const a = (0.34 + p.pz * 0.62).toFixed(2);
        ctx.fillStyle = d.tint ? `rgba(167, 139, 250, ${a})` : `rgba(45, 212, 191, ${a})`;
        ctx.beginPath(); ctx.arc(p.px, p.py, 1.5 + p.pz * 0.85, 0, Math.PI * 2); ctx.fill();
      } else if (i % 3 === 0) {
        ctx.fillStyle = `rgba(148, 210, 240, ${(p.pz * 0.14).toFixed(2)})`;
        ctx.beginPath(); ctx.arc(p.px, p.py, 0.75, 0, Math.PI * 2); ctx.fill();
      }
    }
    ctx.strokeStyle = 'rgba(94, 234, 212, 0.42)';
    ctx.lineWidth = 0.9;
    CONTINENTS.forEach(ring => {
      ctx.beginPath();
      let started = false;
      for (let i = 0; i <= ring.length; i++) {
        const [lon, lat] = ring[i % ring.length];
        const p = proj(llToVec(lat, lon), cx, cy, R);
        if (p.pz > 0.02) {
          if (!started) { ctx.moveTo(p.px, p.py); started = true; }
          else ctx.lineTo(p.px, p.py);
        } else {
          started = false;
        }
      }
      ctx.stroke();
    });

    ctx.restore();

    // Crisp rim highlight
    ctx.strokeStyle = 'rgba(94, 234, 212, 0.34)';
    ctx.lineWidth = 1.4;
    ctx.beginPath(); ctx.arc(cx, cy, R, 0, Math.PI * 2); ctx.stroke();

    // Project all 12 user anchors
    const projUsers = USERS.map(u => proj(u.vec, cx, cy, R));
    const focusId = hoveredId >= 0 ? hoveredId : selectedId;

    // Draw dashed glowing curved network arcs connecting users across Earth (reference style!)
    EDGES.forEach(([a, b], idx) => {
      const pa = projUsers[a], pb = projUsers[b];
      if (pa.pz < -0.15 && pb.pz < -0.15) return;
      const isHi = focusId >= 0 && (a === focusId || b === focusId);
      const vis = Math.max(0.08, Math.min(1, (Math.min(pa.pz, pb.pz) + 0.45) / 1.0));
      const mx = (pa.px + pb.px) * 0.5;
      const my = (pa.py + pb.py) * 0.5;
      // Curve gently outward from sphere center like satellite/network flight paths
      const ox = mx - cx, oy = my - cy;
      const ol = Math.hypot(ox, oy) || 1;
      const lift = isHi ? 34 : 22;
      const cpx = mx + (ox / ol) * lift;
      const cpy = my + (oy / ol) * lift;

      ctx.save();
      ctx.setLineDash(isHi ? [6, 4] : [4, 5]);
      ctx.lineDashOffset = -t * (isHi ? 22 : 12);
      ctx.strokeStyle = isHi
        ? 'rgba(94, 234, 212, 0.95)'
        : 'rgba(186, 230, 253, ' + (0.28 + vis * 0.32).toFixed(2) + ')';
      ctx.lineWidth = isHi ? 1.8 : 1.05;
      ctx.beginPath();
      ctx.moveTo(pa.px, pa.py);
      ctx.quadraticCurveTo(cpx, cpy, pb.px, pb.py);
      ctx.stroke();
      ctx.restore();

      // Animated traveling pulse dot gliding along visible arcs
      if (pa.pz > 0 && pb.pz > 0 && (isHi || idx % 3 === 0)) {
        const u = (t * (isHi ? 0.55 : 0.28) + idx * 0.19) % 1;
        const inv = 1 - u;
        const tx = inv * inv * pa.px + 2 * inv * u * cpx + u * u * pb.px;
        const ty = inv * inv * pa.py + 2 * inv * u * cpy + u * u * pb.py;
        ctx.fillStyle = isHi ? '#FBBF24' : '#5EEAD4';
        ctx.beginPath(); ctx.arc(tx, ty, isHi ? 3.1 : 2.1, 0, Math.PI * 2); ctx.fill();
      }
    });

    // Draw small glowing anchor rings directly on Earth surface under visible pins
    USERS.forEach((u, i) => {
      const p = projUsers[i];
      if (p.pz < 0) return;
      ctx.fillStyle = u.color;
      ctx.beginPath(); ctx.arc(p.px, p.py, 2.8, 0, Math.PI * 2); ctx.fill();
      const pulse = 5 + Math.sin(t * 3 + i) * 2.5;
      ctx.strokeStyle = u.glow;
      ctx.lineWidth = 1.2;
      ctx.beginPath(); ctx.arc(p.px, p.py, pulse, 0, Math.PI * 2); ctx.stroke();
    });

    // Position all 12 real-face teardrop DOM pins in synced 3D perspective
    USERS.forEach((u, i) => {
      const p = projUsers[i];
      const el = pinEls[i];
      const isHi = (focusId === u.id);
      if (p.pz < -0.18) {
        el.style.opacity = '0';
        el.style.pointerEvents = 'none';
        el.style.zIndex = '0';
        return;
      }
      const depth = Math.max(0, Math.min(1, (p.pz + 0.18) / 1.18));
      const scale = isHi ? 1.05 : (0.72 + depth * 0.30);
      const opacity = isHi ? 1 : (0.48 + depth * 0.52);
      el.classList.toggle('is-active', isHi);
      el.style.transform = `translate3d(${p.px.toFixed(1)}px, ${p.py.toFixed(1)}px, 0) translate(-50%, -100%) scale(${scale.toFixed(3)})`;
      el.style.opacity = opacity.toFixed(2);
      el.style.zIndex = isHi ? '50' : String(Math.round(10 + depth * 30));
      el.style.pointerEvents = p.pz > -0.05 ? 'auto' : 'none';
    });

    requestAnimationFrame(frame);
  }
  frame();
})();
</script>

<?php require_once __DIR__ . '/includes/app_shell_end.php'; ?>
