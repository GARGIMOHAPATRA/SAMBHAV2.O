<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/icons.php';
$u = current_user();

function gate_url(string $target, ?array $user): string {
    if ($user) return app_url($target);
    return app_url('auth.php?tab=signup&next=' . urlencode($target));
}

$applications = [
    ['label'=>'Education','img'=>'../img/ui/dash_learn.jpg','title'=>'Inclusive Classrooms',
     'desc'=>'Helping students, parents, and teachers learn and communicate using Indian Sign Language together.'],
    ['label'=>'Collaboration','img'=>'../img/ui/dash_translate.jpg','title'=>'Everyday Learning Desks',
     'desc'=>'Bringing clear two-way visual translation right onto standard laptops and shared screens.'],
    ['label'=>'Video Calls','img'=>'../img/ui/dash_connect.jpg','title'=>'Connected Teams & Families',
     'desc'=>'Empowering meetings and remote conversations with captions, voice output, and live signing.'],
    ['label'=>'National Heritage','img'=>'../img/ui/cultural_anthem.jpg','title'=>'Shared Cultural Pride',
     'desc'=>'Making anthems, pledges, and patriotic readings accessible to every Deaf citizen.'],
    ['label'=>'Civic Values','img'=>'../img/ui/cultural_preamble.jpg','title'=>'Constitutional Literacy',
     'desc'=>'Presenting civic ideals clearly for schools, colleges, and inclusive public assemblies.'],
    ['label'=>'Assemblies','img'=>'../img/ui/cultural_pledge.jpg','title'=>'Unified Participation',
     'desc'=>'Supporting students and educators so everyone participates together confidently.'],
];

$testimonials = [
    ['img'=>'clean/testi_debashis.jpg','name'=>'Shri Debashis Satpathy'],
    ['img'=>'clean/testi_amrutanshu.jpg','name'=>'Dr. Amrutanshu Panigrahi'],
    ['img'=>'clean/testi_seemanchal.jpg','name'=>'Shri Seemanchal Mohanty'],
    ['img'=>'clean/testi_sunil.jpg','name'=>'Shri Sunil Mylarirao Mahalatkar'],
    ['img'=>'clean/testi_priyadarshi.jpg','name'=>'Shri Priyadarshi Nanda'],
    ['img'=>'clean/testi_chinmay.jpg','name'=>'Dr. Ayes Chinmay'],
    ['img'=>'clean/testi_moniska.jpg','name'=>'Ms. Moniska Maheshbhai Patel'],
    ['img'=>'clean/testi_shruti.jpg','name'=>'Ms. Shruti Mishra'],
];

// Student team — exact requested order: 1. Gargi, 2. Subham Nayak (right), 3. Sidharth Kumar, 4. B. Vineet Patro
$developers = [
    ['name'=>'Mohapatra S.H Gargi','role'=>'Student · ML & Validation Lead',
     'work'=>'Led Indian Sign Language dataset curation, preprocessing pipelines, sequence model training, cross-validation benchmarking, and real-time accuracy evaluation across all 169 recognized signs to ensure reliable communication performance.',
     'photo'=>'dev_gargi.jpg','qr'=>'qr_gargi.png'],
    ['name'=>'Subham Nayak','role'=>'Student · 3D Avatar & Animation Lead',
     'work'=>'Engineered the interactive 3D signing interpreter avatar, skeletal motion retargeting, chest-height fingerspelling poses, culturally grounded Indian styling, sequential playback flow, and smooth speech-to-sign visual synthesis.',
     'photo'=>'dev_subham.jpg','qr'=>'qr_subham.png'],
    ['name'=>'Sidharth Kumar','role'=>'Student · UI/UX Designer & Frontend Lead',
     'work'=>'Crafted the visual design language, accessible high-contrast and light/dark themes, responsive web interfaces, inclusive user journeys, front-end integration, and platform deployment for seamless everyday usability.',
     'photo'=>'dev_sidharth.jpg','qr'=>'qr_sidharth.png'],
    ['name'=>'B. Vineet Patro','role'=>'Student · Backend & QA Testing Lead',
     'work'=>'Structured backend API integration, database workflows, live call signaling verification, cross-device functional testing, and systematic quality assurance to keep every user flow dependable and responsive.',
     'photo'=>'dev_vineet.jpg','qr'=>'qr_vineet.png'],
];

$featuredPhotos = ['gallery-12.jpg','gallery-2.jpg','gallery-11.jpg','gallery-14.jpg'];
$allCleanPhotos = [];
for ($g = 1; $g <= 17; $g++) $allCleanPhotos[] = "gallery_clean/gallery-{$g}.jpg";

$faqs = [
    ['q'=>'How does SAMBHAV translate Indian Sign Language in both directions?','a'=>'Sign language users perform gestures in front of a camera to generate live English text and spoken audio, while hearing users speak or type in English or Hindi to see real-time 3D Indian Sign Language interpretation.'],
    ['q'=>'Is SAMBHAV designed for Indian Sign Language (ISL) or ASL?','a'=>'SAMBHAV is engineered specifically for Indian Sign Language (ISL) vocabulary, sentence order, and two-handed fingerspelling — not American Sign Language.'],
    ['q'=>'Do I need to start a video call to translate?','a'=>'No. Sambhav Translate works standalone on a single laptop or desktop. Remote video calling is available separately inside Sambhav Connect.'],
    ['q'=>'Which languages are currently supported?','a'=>'English and Hindi (हिन्दी) are supported across the interface, voice briefings, and speech-to-sign workflows.'],
    ['q'=>'Can both participants see the signing interpreter during a video call?','a'=>'Yes. Deaf participants see a large interpreter alongside the remote caller, and hearing participants also see a live preview confirming what is signed from their speech.'],
    ['q'=>'Can complete beginners learn Indian Sign Language here?','a'=>'Yes. Guided modules cover greetings, full A–Z fingerspelling, daily essentials, and public service phrases with adjustable pace and camera practice.'],
    ['q'=>'Does SAMBHAV include accessibility display settings?','a'=>'Yes. Users can switch between dark and light themes, change languages, enlarge text, enable dyslexia-friendly fonts, adjust contrast, and turn on a reading guide.'],
    ['q'=>'How are national anthems and songs presented in Cultural Heritage?','a'=>'National works such as Jana Gana Mana and Vande Mataram use respectful letter-by-letter fingerspelling so every word is preserved accurately without mistranslation.'],
    ['q'=>'Can institutions and schools use SAMBHAV privately?','a'=>'Yes. Core recognition, avatar interpretation, and local call signaling run on-device so classroom and clinic conversations remain private.'],
    ['q'=>'How can we share feedback or connect with Team HacKNomads?','a'=>'Send a message anytime through the Contact form at the bottom of this page or scan any student profile QR code above to connect on LinkedIn.'],
];

$indiaPins = [
    ['id'=>'del','name'=>'New Delhi & North India','x'=>146,'y'=>126,'note'=>'Schools, universities & national accessibility centers'],
    ['id'=>'bbsr','name'=>'Bhubaneswar & East India','x'=>244,'y'=>238,'note'=>'Connecting classrooms, families & Deaf communities'],
    ['id'=>'mum','name'=>'Mumbai & West India','x'=>108,'y'=>258,'note'=>'Hospitals, workplaces & daily public transit access'],
    ['id'=>'hyd','name'=>'Hyderabad & Deccan','x'=>172,'y'=>282,'note'=>'Expanding inclusive digital communication'],
    ['id'=>'blr','name'=>'Bengaluru & South India','x'=>156,'y'=>342,'note'=>'Inclusive tech & community collaboration hubs'],
    ['id'=>'kol','name'=>'Kolkata & Bengal','x'=>278,'y'=>208,'note'=>'Growing demand for visual sign-first education'],
    ['id'=>'guw','name'=>'Guwahati & Northeast','x'=>338,'y'=>156,'note'=>'Bridging regional accessibility gaps nationwide'],
];
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#060A12">
  <link rel="icon" type="image/png" sizes="32x32" href="<?php echo e(app_url('assets/img/favicon-32.png')); ?>">
  <link rel="icon" type="image/png" sizes="180x180" href="<?php echo e(app_url('assets/img/favicon-180.png')); ?>">
  <link rel="apple-touch-icon" sizes="180x180" href="<?php echo e(app_url('assets/img/favicon-180.png')); ?>">
  <link rel="shortcut icon" href="<?php echo e(app_url('favicon.ico')); ?>">
  <title>SAMBHAV — Indian Sign Language AI Platform</title>
  <link rel="stylesheet" href="<?php echo e(app_url('assets/css/sambhav.css')); ?>?v=5">
  <link rel="stylesheet" href="<?php echo e(app_url('assets/css/landing.css')); ?>?v=10">
</head>
<body class="cosmic-body">

<header class="cx-nav">
  <div class="cx-nav-in">
    <a href="#top" class="cx-brand" aria-label="SAMBHAV Home">
      <img src="<?php echo e(app_url('assets/landing/clean/sambhav_logo_dark.png')); ?>" alt="SAMBHAV — Voicing Every Gesture">
    </a>
    <nav class="cx-links">
      <a href="#reach">Reach</a>
      <a href="#how">How It Works</a>
      <a href="#products">Products</a>
      <a href="#team">Team</a>
      <a href="#faq">FAQ</a>
      <a href="#contact">Contact</a>
    </nav>
    <div class="cx-nav-r">
      <button type="button" class="cx-ico" data-open-a11y title="Accessibility & Languages"><?php echo ic('a11y', 16); ?></button>
      <?php if ($u): ?>
        <a href="<?php echo e(app_url('dashboard.php')); ?>" class="cx-btn cx-btn-sm cx-btn-teal">Open Workspace</a>
      <?php else: ?>
        <a href="<?php echo e(app_url('auth.php')); ?>" class="cx-btn cx-btn-sm cx-btn-glass">Sign In</a>
        <a href="<?php echo e(app_url('auth.php?tab=signup')); ?>" class="cx-btn cx-btn-sm cx-btn-teal">Get Started</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<!-- HERO -->
<section class="cx-hero" id="top">
  <div class="cx-wrap">
    <div class="cx-hero-grid">
      <div>
        <div class="cx-eyebrow">Indian Sign Language AI Ecosystem</div>
        <h1 class="cx-h1">Bridging Deaf and Hearing Communication Through <span>Indian Sign Language.</span></h1>
        <p class="cx-hero-sub">SAMBHAV is an accessible platform that translates Indian Sign Language into clear text and spoken voice in real time — and converts spoken or typed English and Hindi back into live 3D sign language. Sign in once to unlock live translation, inclusive video calling, structured learning, and cultural heritage tools together.</p>

        <div class="cx-hero-ctas">
          <a href="<?php echo e(gate_url('translate.php', $u)); ?>" class="cx-btn cx-btn-teal">Try Sambhav Free <?php echo ic('arrow_r', 16); ?></a>
          <a href="#how" class="cx-btn cx-btn-glass"><?php echo ic('play', 14); ?> See How It Works</a>
        </div>

        <div class="cx-hero-feats">
          <div class="cx-hfeat">
            <span class="cx-hfeat-ic"><?php echo ic('hand', 20); ?></span>
            <div><strong>Sign Recognition</strong><span>Camera to Text &amp; Voice</span></div>
          </div>
          <div class="cx-hfeat">
            <span class="cx-hfeat-ic"><?php echo ic('mic', 20); ?></span>
            <div><strong>Speech to ISL</strong><span>Live 3D Interpreter</span></div>
          </div>
          <div class="cx-hfeat">
            <span class="cx-hfeat-ic"><?php echo ic('video', 20); ?></span>
            <div><strong>Video Calling</strong><span>Live Two-Way Captions</span></div>
          </div>
        </div>
      </div>

      <div class="cx-avatar-stage">
        <iframe id="heroAvatar" data-avatar-sync src="<?php echo e(app_url('sambhav-avatar/embed.php?hero=1&bg=cosmic')); ?>" title="3D ISL Sign Interpreter" allow="microphone"></iframe>
        <div class="cx-seq-bar" id="heroWordsRibbon">
          <button type="button" class="cx-seq-btn active" data-hw-idx="0">Namaste</button>
          <button type="button" class="cx-seq-btn" data-hw-idx="1">Welcome</button>
          <button type="button" class="cx-seq-btn" data-hw-idx="2">Good Morning</button>
          <button type="button" class="cx-seq-btn" data-hw-idx="3">Good</button>
          <button type="button" class="cx-seq-btn" data-hw-idx="4">Are You Fine</button>
          <button type="button" class="cx-seq-btn" data-hw-idx="5">Thank You</button>
        </div>
        <div class="cx-orbit-ctrl">
          <span>Drag to rotate · Scroll to zoom</span>
          <button type="button" id="replayOrbitBtn">Replay 360°</button>
        </div>
      </div>
    </div>

    <div class="cx-dock">
      <a href="<?php echo e(gate_url('translate.php?mode=sign', $u)); ?>" class="cx-dock-card">
        <div class="cx-dock-head"><span>Live Translation</span><span style="font-size:0.74rem;color:var(--c-teal)">Try →</span></div>
        <div class="cx-dock-inner">
          <small>ISL → English</small>
          <div id="livePhraseCycle" style="font-size:0.93rem;color:#F8FAFC">Namaste <span style="color:#2DD4BF">→</span> Hello, how can I help you?</div>
        </div>
      </a>

      <a href="<?php echo e(gate_url('connect.php', $u)); ?>" class="cx-dock-card cx-dock-call">
        <img src="<?php echo e(app_url('assets/landing/megan_videocall.jpg')); ?>" alt="Accessible Video Call">
        <div class="cx-dock-call-top">
          <span style="font-weight:700;font-size:0.9rem;text-shadow:0 2px 8px rgba(0,0,0,0.75)">Video Call</span>
          <span class="cx-live-pill">Live</span>
        </div>
        <div class="cx-dock-call-btns">
          <span class="cx-mini-cbtn"><?php echo ic('mic', 13); ?></span>
          <span class="cx-mini-cbtn"><?php echo ic('cam', 13); ?></span>
          <span class="cx-mini-cbtn red"><?php echo ic('phone_off', 13); ?></span>
        </div>
      </a>

      <a href="<?php echo e(gate_url('translate.php?mode=text', $u)); ?>" class="cx-dock-card">
        <div class="cx-dock-head"><span>Speech → ISL</span><span style="font-size:0.74rem;color:var(--c-teal)">Try →</span></div>
        <div class="cx-wave" aria-hidden="true">
          <?php for ($w = 0; $w < 22; $w++): ?>
            <i style="animation-delay:<?php echo ($w * 0.08); ?>s;height:<?php echo 10 + (($w * 13) % 30); ?>px"></i>
          <?php endfor; ?>
        </div>
        <div style="font-size:0.81rem;color:#94A3B8">Real-time sign interpretation</div>
      </a>
    </div>
  </div>
</section>

<!-- INTERACTIVE INDIA MAP & REACH -->
<section class="cx-sec alt" id="reach">
  <div class="cx-wrap">
    <div class="cx-india-grid rv">
      <div class="cx-map-stage" style="padding:18px">
        <img src="<?php echo e(app_url('assets/landing/india_map.svg')); ?>" alt="Map of India showing nationwide Indian Sign Language accessibility network" style="width:100%;max-width:440px;height:auto;display:block;filter:drop-shadow(0 16px 38px rgba(45,212,191,0.18))">
      </div>

      <div>
        <div class="cx-eyebrow">Why It Matters</div>
        <h2 class="cx-h2">Serving <span>63 Million+</span> Across India.</h2>
        <p class="cx-lead" style="margin-bottom:26px">Across cities, towns, and rural districts, Deaf and hard-of-hearing citizens face everyday communication barriers with far too few certified interpreters. Click any pin on the map to explore regional accessibility needs.</p>
        <div class="cx-stat-cards">
          <div class="cx-stat-tile"><strong>63M+</strong><span>Deaf &amp; hard-of-hearing people living across India</span></div>
          <div class="cx-stat-tile"><strong>&lt; 300</strong><span>Certified ISL interpreters serving the entire country</span></div>
          <div class="cx-stat-tile"><strong>169</strong><span>Everyday signs &amp; letters recognized live on camera</span></div>
          <div class="cx-stat-tile"><strong>2</strong><span>Supported languages: English and Hindi</span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ANIMATED JOURNEY FLOWCHART PIPELINE -->
<section class="cx-sec" id="how">
  <div class="cx-wrap">
    <div class="cx-head rv">
      <div class="cx-eyebrow">System Flow</div>
      <h2 class="cx-h2">One Platform. <span>Both Directions.</span></h2>
      <p class="cx-lead">Follow how every gesture or spoken sentence moves smoothly from input to clear understanding.</p>
    </div>

    <div class="cx-flow-tabs rv" id="flowTabs">
      <button type="button" class="cx-flow-tab active" data-flow="d2h">Sign → Speech &amp; Text</button>
      <button type="button" class="cx-flow-tab" data-flow="h2d">Speech → 3D Sign</button>
    </div>
    <div class="cx-flow-prog rv"><i id="flowProgBar"></i></div>

    <div class="cx-pipeline rv" id="flowD2H">
      <div class="cx-pipe-track"><div class="cx-pipe-runner"></div></div>
      <div class="cx-pipe-nodes">
        <div class="cx-pnode"><img class="cx-pnode-img" src="<?php echo e(app_url('assets/landing/gallery_clean/gallery-12.jpg')); ?>" alt="Capture signs"><div class="cx-pnode-ic"><?php echo ic('cam', 20); ?></div><h3>1. Capture Signs</h3><p>Camera tracks natural hand gestures with real-time framing feedback.</p></div>
        <div class="cx-pnode"><img class="cx-pnode-img" src="<?php echo e(app_url('assets/landing/gallery_clean/gallery-9.jpg')); ?>" alt="Track landmarks"><div class="cx-pnode-ic"><?php echo ic('hand', 20); ?></div><h3>2. Track Landmarks</h3><p>Pose, both hands, and finger geometry analyzed privately on device.</p></div>
        <div class="cx-pnode"><img class="cx-pnode-img" src="<?php echo e(app_url('assets/landing/gallery_clean/gallery-8.jpg')); ?>" alt="Classify sequence"><div class="cx-pnode-ic"><?php echo ic('sparkles', 20); ?></div><h3>3. Classify Sequence</h3><p>Stable prediction filters remove flicker before emitting words.</p></div>
        <div class="cx-pnode"><img class="cx-pnode-img" src="<?php echo e(app_url('assets/landing/gallery_clean/gallery-13.jpg')); ?>" alt="Text and voice"><div class="cx-pnode-ic"><?php echo ic('volume', 20); ?></div><h3>4. Text &amp; Voice</h3><p>Clear English captions appear instantly and speak aloud to listeners.</p></div>
      </div>
    </div>

    <div class="cx-pipeline" id="flowH2D" style="display:none">
      <div class="cx-pipe-track"><div class="cx-pipe-runner"></div></div>
      <div class="cx-pipe-nodes">
        <div class="cx-pnode"><img class="cx-pnode-img" src="<?php echo e(app_url('assets/landing/gallery_clean/gallery-15.jpg')); ?>" alt="Speak or type"><div class="cx-pnode-ic"><?php echo ic('mic', 20); ?></div><h3>1. Speak or Type</h3><p>Input in English or Hindi using voice or keyboard.</p></div>
        <div class="cx-pnode"><img class="cx-pnode-img" src="<?php echo e(app_url('assets/landing/gallery_clean/gallery-17.jpg')); ?>" alt="ISL mapping"><div class="cx-pnode-ic"><?php echo ic('translate', 20); ?></div><h3>2. ISL Mapping</h3><p>Converts sentence grammar into natural Indian Sign Language order.</p></div>
        <div class="cx-pnode"><img class="cx-pnode-img" src="<?php echo e(app_url('assets/landing/megan_cosmic.png')); ?>" alt="3D avatar signs" style="object-position:center 15%"><div class="cx-pnode-ic"><?php echo ic('user', 20); ?></div><h3>3. 3D Avatar Signs</h3><p>Fluid phrases, everyday words, and clear A–Z fingerspelling.</p></div>
        <div class="cx-pnode"><img class="cx-pnode-img" src="<?php echo e(app_url('assets/landing/gallery_clean/gallery-1.jpg')); ?>" alt="Clear visual reply"><div class="cx-pnode-ic"><?php echo ic('check', 20); ?></div><h3>4. Clear Reply</h3><p>Deaf viewers follow signs at a comfortable, adjustable pace.</p></div>
      </div>
    </div>
  </div>
</section>

<!-- SIDE-BY-SIDE ANIMATED PRODUCTS -->
<section class="cx-sec alt" id="products">
  <div class="cx-wrap">
    <div class="cx-head rv">
      <div class="cx-eyebrow">Products</div>
      <h2 class="cx-h2">Built for <span>Desks</span> &amp; Live <span>Calls.</span></h2>
      <p class="cx-lead">Interactive two-way communication tools ready for classrooms, clinics, offices, and homes.</p>
    </div>

    <div class="cx-prod-grid">
      <article class="cx-prod-card rv">
        <div class="cx-mockup">
          <div class="cx-mock-bar"><span>Sambhav Translate</span><span class="cx-live-pill">Active</span></div>
          <div class="cx-mock-split">
            <div class="cx-mock-av"><img src="<?php echo e(app_url('assets/landing/megan_cosmic.png')); ?>" alt="3D Sign Interpreter"><div class="cx-scan-line"></div></div>
            <div class="cx-mock-side">
              <div class="cx-mock-box"><small style="color:#5EEAD4;display:block;font-size:0.64rem;font-weight:700">SPEECH → ISL</small><span id="mockTransTxt">“How can I help you?”</span></div>
              <div class="cx-wave" style="height:26px;margin:0"><?php for ($i=0;$i<12;$i++): ?><i style="width:3px;animation-delay:<?php echo $i*0.1; ?>s"></i><?php endfor; ?></div>
              <div class="cx-mock-box" style="font-size:0.72rem;color:#CBD5E1">English · हिन्दी</div>
            </div>
          </div>
        </div>
        <div style="display:flex;flex-direction:column;flex:1">
          <h3 style="font-size:1.48rem;font-weight:800;margin:0 0 8px;color:#fff">Sambhav Translate</h3>
          <p style="font-size:0.92rem;color:var(--c-ink-2);margin:0">Instant two-way sign translation and quick dictionary lookup on any laptop or desktop.</p>
          <ul class="cx-list">
            <li>Live camera sign recognition with hand-tracking indicators</li>
            <li>Voice and text input translated into real-time 3D signing</li>
            <li>Adjustable playback speed, editable sentences, and spoken output</li>
          </ul>
          <a href="<?php echo e(gate_url('translate.php', $u)); ?>" class="cx-btn cx-btn-teal cx-btn-sm" style="align-self:flex-start;margin-top:auto">Open Translate <?php echo ic('arrow_r', 14); ?></a>
        </div>
      </article>

      <article class="cx-prod-card rv">
        <div class="cx-mockup">
          <div class="cx-mock-bar"><span>Sambhav Connect</span><span class="cx-live-pill">Encrypted</span></div>
          <div class="cx-mock-split">
            <div class="cx-mock-av"><img src="<?php echo e(app_url('assets/landing/gallery_clean/gallery-11.jpg')); ?>" alt="Live session participants"><div class="cx-scan-line" style="animation-delay:1.4s"></div></div>
            <div class="cx-mock-side">
              <div class="cx-mock-av" style="aspect-ratio:4/3"><img src="<?php echo e(app_url('assets/landing/megan_videocall.jpg')); ?>" alt="Live Sign Interpreter View" style="object-position:center 12%"></div>
              <div class="cx-mock-box" style="text-align:center;color:#5EEAD4;font-size:0.72rem;font-weight:700" id="mockCallTxt">Live Captions Synced</div>
            </div>
          </div>
        </div>
        <div style="display:flex;flex-direction:column;flex:1">
          <h3 style="font-size:1.48rem;font-weight:800;margin:0 0 8px;color:#fff">Sambhav Connect</h3>
          <p style="font-size:0.92rem;color:var(--c-ink-2);margin:0">Accessible video calling rooms built so Deaf and hearing callers communicate comfortably face to face.</p>
          <ul class="cx-list">
            <li>Clean meeting layout pairing live video with real-time sign interpretation</li>
            <li>Direct peer-to-peer rooms with simple shareable codes</li>
            <li>Integrated captions, spoken readout, and synchronized session chat</li>
          </ul>
          <a href="<?php echo e(gate_url('connect.php', $u)); ?>" class="cx-btn cx-btn-teal cx-btn-sm" style="align-self:flex-start;margin-top:auto">Open Video Call <?php echo ic('arrow_r', 14); ?></a>
        </div>
      </article>
    </div>
  </div>
</section>

<!-- APPLICATIONS (Clean Graphic Cards — Zero School Photos, Zero Robots!) -->
<section class="cx-sec" id="applications">
  <div class="cx-wrap">
    <div class="cx-head rv">
      <div class="cx-eyebrow">Applications</div>
      <h2 class="cx-h2">Built for <span>Everyday</span> Environments.</h2>
      <p class="cx-lead">Designed to support direct, respectful communication wherever clarity matters.</p>
    </div>
  </div>
  <div class="cx-marquee-wrap">
    <div class="cx-marquee-track">
      <?php for ($rep = 0; $rep < 2; $rep++): foreach ($applications as $s): ?>
        <article class="cx-sector-card">
          <img class="cx-sector-img" src="<?php echo e(app_url('assets/landing/' . $s['img'])); ?>" alt="<?php echo e($s['title']); ?>" loading="lazy">
          <div class="cx-sector-b">
            <small><?php echo e($s['label']); ?></small>
            <h3><?php echo e($s['title']); ?></h3>
            <p><?php echo e($s['desc']); ?></p>
          </div>
        </article>
      <?php endforeach; endfor; ?>
    </div>
  </div>
</section>

<!-- REAL SCHOOL & COMMUNITY GALLERY + AUTOPLAY SCHOOL VISIT VIDEO -->
<section class="cx-sec alt" id="gallery">
  <div class="cx-wrap">
    <!-- Centered Auto-Playing School Visit Video -->
    <div class="cx-video-card rv">
      <div class="cx-eyebrow">Community Visit</div>
      <h2 class="cx-h2" style="font-size:clamp(1.6rem,2.8vw,2.15rem);text-align:center">Bipin Bihari Choudhury <span>School Visit</span></h2>
      <p style="font-size:0.96rem;color:var(--c-ink-2);line-height:1.68;max-width:680px;margin:0 auto">We visited Bipin Bihari Choudhury Vocational Higher Secondary School for the Hearing Impaired in Unit-3, Bhubaneswar to demonstrate SAMBHAV live, listen directly to students and teachers, and refine the experience around real classroom needs.</p>
      <div class="cx-video-frame">
        <video src="<?php echo e(app_url('assets/landing/videos/school_visit.mp4')); ?>" autoplay muted loop playsinline controls preload="metadata"></video>
      </div>
    </div>

    <div class="cx-head rv">
      <h2 class="cx-h2">School &amp; <span>Community Moments.</span></h2>
    </div>
    <div class="cx-photo-grid rv">
      <?php foreach ($featuredPhotos as $fn): ?>
        <div class="cx-ptile" data-lb="<?php echo e(app_url('assets/landing/gallery_clean/' . $fn)); ?>" data-lb-group="school">
          <img src="<?php echo e(app_url('assets/landing/gallery_clean/' . $fn)); ?>" alt="Community session" loading="lazy">
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="cx-marquee-wrap">
    <div class="cx-strip-track">
      <?php for ($rep = 0; $rep < 2; $rep++): foreach ($allCleanPhotos as $gp): ?>
        <div class="cx-strip-thumb" data-lb="<?php echo e(app_url('assets/landing/' . $gp)); ?>" data-lb-group="school">
          <img src="<?php echo e(app_url('assets/landing/' . $gp)); ?>" alt="Session photo" loading="lazy">
        </div>
      <?php endforeach; endfor; ?>
    </div>
  </div>
</section>

<!-- TEAM HacKNomads STORY -->
<section class="cx-sec" id="story">
  <div class="cx-wrap">
    <div class="cx-story-grid rv">
      <div class="cx-story-photo">
        <img src="<?php echo e(app_url('assets/landing/team_hacknomads.jpg')); ?>" alt="Team HacKNomads">
      </div>
      <div class="cx-story-card">
        <div class="cx-eyebrow">Our Story</div>
        <h2 class="cx-h2">From Team <span>HacKNomads.</span></h2>
        <blockquote class="cx-story-quote">
          “What began as an idea became a meaningful journey of learning, understanding, and connection. Our interaction with the Deaf community opened our eyes to the importance of inclusive communication and the joy of discovering new possibilities together. These experiences inspire us every day to build accessible technology toward a self-reliant India — Atmanirbhar Bharat.”
        </blockquote>
        <div style="font-size:0.94rem;font-weight:700;color:var(--c-teal);letter-spacing:0.02em">— Team HacKNomads</div>
      </div>
    </div>
  </div>
</section>

<!-- ENDORSEMENTS -->
<section class="cx-sec alt" id="endorsements">
  <div class="cx-wrap">
    <div class="cx-head center rv">
      <h2 class="cx-h2">Endorsements</h2>
    </div>
    <div class="cx-testi-shell rv">
      <div class="cx-testi-stage" id="testiStage">
        <?php foreach ($testimonials as $i => $t):
          $pos = $i === 0 ? '0' : ($i === 1 ? 'next' : ($i === count($testimonials) - 1 ? 'prev' : 'hide')); ?>
          <div class="cx-tcard" data-tidx="<?php echo $i; ?>" data-pos="<?php echo $pos; ?>">
            <img src="<?php echo e(app_url('assets/landing/' . $t['img'])); ?>" alt="<?php echo e($t['name']); ?>" loading="lazy">
          </div>
        <?php endforeach; ?>
      </div>
      <div class="cx-testi-nav">
        <button type="button" class="cx-btn cx-btn-sm cx-btn-glass" id="testiPrev">← Prev</button>
        <div class="cx-dots" id="testiDots">
          <?php foreach ($testimonials as $i => $t): ?>
            <button type="button" class="cx-dot <?php echo $i === 0 ? 'active' : ''; ?>" data-tdot="<?php echo $i; ?>" aria-label="View endorsement <?php echo $i + 1; ?>"></button>
          <?php endforeach; ?>
        </div>
        <button type="button" class="cx-btn cx-btn-sm cx-btn-teal" id="testiNext">Next →</button>
      </div>
    </div>
  </div>
</section>

<!-- SOFTENED PAMPHLETS & HANDWRITTEN FEEDBACK -->
<section class="cx-sec" id="highlights">
  <div class="cx-wrap">
    <div class="cx-head rv">
      <h2 class="cx-h2">Exhibition Highlights</h2>
    </div>
    <div class="cx-art-2 rv">
      <div class="cx-acard pamphlet" data-lb="<?php echo e(app_url('assets/landing/clean/pamphlet_arch.jpg')); ?>" data-lb-group="pamphlets">
        <img src="<?php echo e(app_url('assets/landing/clean/pamphlet_arch.jpg')); ?>" alt="SAMBHAV Pamphlet" loading="lazy">
      </div>
      <div class="cx-acard pamphlet" data-lb="<?php echo e(app_url('assets/landing/clean/pamphlet_team.jpg')); ?>" data-lb-group="pamphlets">
        <img src="<?php echo e(app_url('assets/landing/clean/pamphlet_team.jpg')); ?>" alt="Team HacKNomads Pamphlet" loading="lazy">
      </div>
    </div>
    <div class="cx-art-4 rv">
      <?php for ($i = 1; $i <= 4; $i++): ?>
        <div class="cx-acard note" data-lb="<?php echo e(app_url('assets/landing/clean/feedback_' . $i . '.jpg')); ?>" data-lb-group="feedback">
          <img src="<?php echo e(app_url('assets/landing/clean/feedback_' . $i . '.jpg')); ?>" alt="Feedback card <?php echo $i; ?>" loading="lazy">
        </div>
      <?php endfor; ?>
    </div>
    <div class="cx-exh-grid rv">
      <?php
        $exhPhotos = [
          ['file' => 'exhibition_1.jpg', 'alt' => 'Exhibition Highlight 1 — Team at Sambhav booth', 'pos' => 'center 22%'],
          ['file' => 'exhibition_2.jpg', 'alt' => 'Exhibition Highlight 2 — Live sign demonstration', 'pos' => 'center 22%'],
          ['file' => 'exhibition_3.jpg', 'alt' => 'Exhibition Highlight 3 — Team HacKNomads group photo', 'pos' => 'center 20%'],
          ['file' => 'exhibition_4.jpg', 'alt' => 'Exhibition Highlight 4 — Abinya participant badges', 'pos' => 'center 42%'],
          ['file' => 'exhibition_5.jpg', 'alt' => 'Exhibition Highlight 5 — Team after the event', 'pos' => 'center 22%'],
        ];
        foreach ($exhPhotos as $idx => $ep):
          $exhUrl = app_url('assets/landing/exhibition/' . $ep['file']);
      ?>
        <div class="cx-acard exh-item <?php echo $idx < 2 ? 'exh-wide' : ''; ?>" data-lb="<?php echo e($exhUrl); ?>" data-lb-group="exhibition">
          <img src="<?php echo e($exhUrl); ?>" alt="<?php echo e($ep['alt']); ?>" style="object-position:<?php echo e($ep['pos']); ?>" loading="lazy">
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- BUILT BY STUDENTS — TEAM HACKNOMADS -->
<section class="cx-sec alt" id="team">
  <div class="cx-wrap">
    <div class="cx-head rv">
      <div class="cx-eyebrow">Team HacKNomads</div>
      <h2 class="cx-h2">Built by <span>Students</span> With Purpose.</h2>
      <p class="cx-lead">Meet the student team behind Sambhav’s models, 3D avatar, UI/UX design, and testing. Select Connect to scan their LinkedIn QR code.</p>
    </div>
    <div class="cx-team-grid rv">
      <?php foreach ($developers as $d): ?>
        <article class="cx-profile-card">
          <div class="cx-profile-img"><img src="<?php echo e(app_url('assets/landing/' . $d['photo'])); ?>" alt="<?php echo e($d['name']); ?>" loading="lazy"></div>
          <div class="cx-profile-meta">
            <h3 class="cx-profile-name"><?php echo e($d['name']); ?></h3>
            <div class="cx-profile-role"><?php echo e($d['role']); ?></div>
            <p class="cx-profile-work"><?php echo e($d['work']); ?></p>
            <button type="button" class="cx-dev-connect" data-dev='<?php echo e(json_encode($d)); ?>'>Connect on LinkedIn →</button>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- FANCY CENTERED FAQ -->
<section class="cx-sec" id="faq">
  <div class="cx-wrap">
    <div class="cx-head center rv">
      <div class="cx-eyebrow">Help &amp; Support</div>
      <h2 class="cx-h2">Frequently Asked <span>Questions.</span></h2>
      <p class="cx-lead">Quick, clear answers about Indian Sign Language support and getting started.</p>
    </div>
    <div class="cx-faq rv">
      <?php foreach ($faqs as $i => $fq): ?>
        <div class="cx-fitem <?php echo $i === 0 ? 'open' : ''; ?>">
          <button type="button" class="cx-fq">
            <span style="display:flex;align-items:center"><span class="cx-fnum"><?php echo sprintf('%02d', $i + 1); ?></span><?php echo e($fq['q']); ?></span>
            <span class="p">+</span>
          </button>
          <div class="cx-fa-wrap"><div class="cx-fa-inner"><div class="cx-fa"><?php echo e($fq['a']); ?></div></div></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- FOOTER — Crisp Logo, Crafted with Love, Pinned White Google Map, Modern Form & Centered © 2027 -->
<footer class="cx-footer" id="contact">
  <div class="cx-wrap">
    <div class="cx-foot-top">
      <div>
        <img src="<?php echo e(app_url('assets/landing/clean/sambhav_logo_dark.png')); ?>" alt="SAMBHAV — Voicing Every Gesture" style="height:68px;width:auto;margin-bottom:16px">
        <p style="font-size:0.95rem;line-height:1.68;color:#B6C3D4;max-width:480px;margin:0 0 18px">Empowering two-way accessible communication for classrooms, workplaces, and everyday life through Indian Sign Language AI.</p>
        <div style="display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:999px;background:rgba(45,212,191,0.1);border:1px solid rgba(45,212,191,0.28);color:#5EEAD4;font-size:0.78rem;font-weight:700;margin-bottom:10px">
          Crafted with Love in Odisha, India
        </div>
        <!-- Clean White Google Map Pinning Exact ITER Bhubaneswar Location -->
        <div class="cx-map-card">
          <iframe
            title="ITER Siksha O Anusandhan Bhubaneswar Google Map"
            src="https://maps.google.com/maps?q=20.2499,85.8002&amp;z=16&amp;output=embed"
            style="width:100%;height:220px;border:0;display:block"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
        <div style="font-size:0.8rem;color:#94A3B8;margin-top:8px">ITER, Siksha 'O' Anusandhan, Jagamara, Khandagiri, Bhubaneswar, Odisha 751030</div>
      </div>

      <div class="cx-contact-card">
        <div class="cx-eyebrow" style="margin-bottom:10px">Connect With Us</div>
        <h3 style="margin:0 0 6px;font-size:1.45rem;font-weight:800;color:#fff">Send Us a Message</h3>
        <p style="margin:0 0 22px;font-size:0.88rem;color:#94A3B8;line-height:1.5">Questions, demonstrations, collaborations, or feedback — drop us a note privately here.</p>
        <form id="contactForm" style="display:flex;flex-direction:column;gap:14px">
          <input type="text" name="name" class="cx-cinput" placeholder="Full Name" required>
          <input type="email" name="email" class="cx-cinput" placeholder="Email Address" required>
          <textarea name="message" class="cx-cinput" rows="4" placeholder="Write your message..." required style="resize:vertical"></textarea>
          <div id="contactStatus" style="display:none;font-size:0.82rem;font-weight:600;padding:10px 14px;border-radius:12px"></div>
          <button type="submit" id="contactSubmitBtn" class="cx-btn cx-btn-teal" style="width:100%">Send Message <?php echo ic('arrow_r', 16); ?></button>
        </form>
      </div>
    </div>

    <div class="cx-foot-cols" style="grid-template-columns:repeat(3, minmax(0, 1fr))">
      <div>
        <div class="cx-foot-h">Platform</div>
        <div class="cx-foot-l">
          <a href="<?php echo e(gate_url('translate.php', $u)); ?>">Sambhav Translate</a>
          <a href="<?php echo e(gate_url('connect.php', $u)); ?>">Sambhav Connect</a>
          <a href="<?php echo e(gate_url('learn.php', $u)); ?>">Learning Modules</a>
          <a href="<?php echo e(gate_url('cultural.php', $u)); ?>">Cultural Heritage</a>
          <a href="<?php echo e(gate_url('dictionary.php', $u)); ?>">Sign Dictionary</a>
        </div>
      </div>
      <div>
        <div class="cx-foot-h">Explore</div>
        <div class="cx-foot-l">
          <a href="#reach">India Reach</a>
          <a href="#how">How It Works</a>
          <a href="#story">Team HacKNomads</a>
          <a href="#endorsements">Endorsements</a>
          <a href="#faq">FAQ</a>
        </div>
      </div>
      <div>
        <div class="cx-foot-h">Official ISL &amp; Accessibility</div>
        <div class="cx-foot-l">
          <a href="https://islrtc.nic.in" target="_blank" rel="noopener">ISLRTC — Govt. of India ↗</a>
          <a href="https://islrtc.nic.in/isl-dictionary" target="_blank" rel="noopener">Official ISL Dictionary ↗</a>
          <a href="https://disabilityaffairs.gov.in" target="_blank" rel="noopener">DEPwD India ↗</a>
          <a href="https://nadindia.org" target="_blank" rel="noopener">National Assoc. of the Deaf ↗</a>
          <a href="https://www.diksha.gov.in" target="_blank" rel="noopener">DIKSHA (NCERT ISL) ↗</a>
          <a href="https://www.disabilityaffairs.gov.in/content/page/accessible-india-campaign.php" target="_blank" rel="noopener">Accessible India Campaign ↗</a>
        </div>
      </div>
    </div>

    <div class="cx-foot-b">
      <strong style="color:#E2E8F0">© 2027 SAMBHAV · Team HacKNomads</strong>
    </div>
  </div>
</footer>

<div class="cx-dmodal" id="devModal" role="dialog" aria-modal="true">
  <div class="cx-dmodal-card">
    <button type="button" class="cx-dmodal-x" id="devModalClose" aria-label="Close"><?php echo ic('x', 16); ?></button>
    <img id="dmPhoto" src="" alt="" style="width:96px;height:96px;border-radius:16px;object-fit:cover;object-position:center 12%;border:2px solid var(--c-teal);margin:0 auto 12px">
    <h3 id="dmName" style="margin:0 0 4px;font-size:1.25rem;font-weight:850;color:#fff"></h3>
    <div id="dmRole" style="font-size:0.86rem;font-weight:800;color:var(--c-teal);margin-bottom:10px"></div>
    <p id="dmWork" style="font-size:0.84rem;color:#B6C3D4;margin:0 0 20px;line-height:1.55"></p>
    <div style="background:#fff;border-radius:16px;padding:12px;width:190px;height:190px;margin:0 auto 12px;display:grid;place-items:center">
      <img id="dmQr" src="" alt="LinkedIn QR" style="width:100%;height:100%;object-fit:contain">
    </div>
    <div style="font-size:0.78rem;color:#94A3B8">Scan with your phone camera to connect on LinkedIn</div>
  </div>
</div>

<div class="cx-lb" id="cxLb" role="dialog" aria-modal="true">
  <button type="button" class="cx-lb-close" id="cxLbClose" aria-label="Close">×</button>
  <button type="button" class="cx-lb-nav prev" id="cxLbPrev" aria-label="Previous photo">‹</button>
  <img id="cxLbImg" src="" alt="">
  <button type="button" class="cx-lb-nav next" id="cxLbNext" aria-label="Next photo">›</button>
  <div class="cx-lb-count" id="cxLbCount" style="display:none">1 / 1</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const baseLanding = <?php echo json_encode(app_url('assets/landing/')); ?>;

  // 1. Live 3D Interpreter Active-Word Sync
  const heroFrame = document.getElementById('heroAvatar');
  const wordBtns = Array.from(document.querySelectorAll('#heroWordsRibbon [data-hw-idx]'));
  window.addEventListener('message', (ev) => {
    const d = ev.data;
    if (!d || d.source !== 'sambhav-avatar') return;
    if (d.type === 'heroWord' && typeof d.idx === 'number') {
      wordBtns.forEach((b, i) => b.classList.toggle('active', i === d.idx));
    }
  });
  wordBtns.forEach(b => b.addEventListener('click', () => {
    const idx = parseInt(b.getAttribute('data-hw-idx'), 10);
    wordBtns.forEach((x, i) => x.classList.toggle('active', i === idx));
    Sambhav.sendToAvatar(heroFrame, { type: 'playHeroIndex', idx });
  }));
  document.getElementById('replayOrbitBtn').onclick = () => Sambhav.sendToAvatar(heroFrame, { type: 'replayHeroOrbit' });

  // 2. Live Preview Mockup Cycles
  const phrases = [
    ['Namaste', 'Hello, how can I help you?'],
    ['Hospital', 'Where is the consultation desk?'],
    ['Thank You', 'I understood clearly.'],
    ['Good Morning', 'Welcome to our classroom.'],
  ];
  const callStates = ['Live Captions Synced', 'Sign Interpreter Ready', 'Voice Output Active'];
  let pi = 0;
  setInterval(() => {
    pi = (pi + 1) % phrases.length;
    const el = document.getElementById('livePhraseCycle');
    if (el) el.innerHTML = phrases[pi][0] + ' <span style="color:#2DD4BF">→</span> ' + phrases[pi][1];
    const mt = document.getElementById('mockTransTxt');
    if (mt) mt.textContent = '“' + phrases[pi][1] + '”';
    const mc = document.getElementById('mockCallTxt');
    if (mc) mc.textContent = callStates[pi % callStates.length];
  }, 3200);

  // 3. Auto-Alternating Two-Way Flow Pipeline
  const flowBtns = Array.from(document.querySelectorAll('[data-flow]'));
  const flowD2H = document.getElementById('flowD2H');
  const flowH2D = document.getElementById('flowH2D');
  const flowBar = document.getElementById('flowProgBar');
  let flowKey = 'd2h', flowPaused = false;
  function setFlow(f) {
    flowKey = f;
    flowBtns.forEach(x => x.classList.toggle('active', x.getAttribute('data-flow') === f));
    if (flowD2H) flowD2H.style.display = f === 'd2h' ? 'block' : 'none';
    if (flowH2D) flowH2D.style.display = f === 'h2d' ? 'block' : 'none';
    if (flowBar) { flowBar.style.animation = 'none'; void flowBar.offsetWidth; flowBar.style.animation = 'flowBar 4.5s linear infinite'; }
  }
  flowBtns.forEach(b => b.addEventListener('click', () => setFlow(b.getAttribute('data-flow'))));
  document.getElementById('how')?.addEventListener('mouseenter', () => { flowPaused = true; });
  document.getElementById('how')?.addEventListener('mouseleave', () => { flowPaused = false; });
  setInterval(() => { if (!flowPaused) setFlow(flowKey === 'd2h' ? 'h2d' : 'd2h'); }, 4500);

  // 5. Testimonials Carousel
  const TESTIS = <?php echo json_encode($testimonials); ?>;
  const tCards = Array.from(document.querySelectorAll('#testiStage .cx-tcard'));
  const tDots = Array.from(document.querySelectorAll('#testiDots .cx-dot'));
  let tIdx = 0, tTimer = null;
  function setTesti(i) {
    const n = TESTIS.length;
    tIdx = ((i % n) + n) % n;
    const prev = (tIdx - 1 + n) % n, next = (tIdx + 1) % n;
    tCards.forEach((c, k) => c.setAttribute('data-pos', k === tIdx ? '0' : (k === prev ? 'prev' : (k === next ? 'next' : 'hide'))));
    tDots.forEach((d, k) => d.classList.toggle('active', k === tIdx));
  }
  const runTesti = () => { clearInterval(tTimer); tTimer = setInterval(() => setTesti(tIdx + 1), 4600); };
  runTesti();
  document.getElementById('testiPrev').onclick = () => { setTesti(tIdx - 1); runTesti(); };
  document.getElementById('testiNext').onclick = () => { setTesti(tIdx + 1); runTesti(); };
  tDots.forEach(d => d.addEventListener('click', () => { setTesti(parseInt(d.getAttribute('data-tdot'), 10)); runTesti(); }));
  tCards.forEach((c, k) => c.addEventListener('click', () => {
    if (c.getAttribute('data-pos') === '0') openLb(baseLanding + TESTIS[k].img);
    else { setTesti(k); runTesti(); }
  }));

  // 6. Developer Connect Modal
  const devModal = document.getElementById('devModal');
  document.querySelectorAll('[data-dev]').forEach(btn => btn.addEventListener('click', () => {
    const d = JSON.parse(btn.getAttribute('data-dev'));
    document.getElementById('dmPhoto').src = baseLanding + d.photo;
    document.getElementById('dmName').textContent = d.name;
    document.getElementById('dmRole').textContent = d.role;
    document.getElementById('dmWork').textContent = d.work;
    document.getElementById('dmQr').src = baseLanding + d.qr;
    devModal.classList.add('open');
  }));
  document.getElementById('devModalClose').onclick = () => devModal.classList.remove('open');
  devModal.addEventListener('click', (e) => { if (e.target === devModal) devModal.classList.remove('open'); });

  // 7. Contact Form
  document.getElementById('contactForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.target;
    const btn = document.getElementById('contactSubmitBtn');
    const st = document.getElementById('contactStatus');
    btn.disabled = true;
    try {
      const r = await fetch('api/contact.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(Object.fromEntries(new FormData(form).entries())) });
      const j = await r.json();
      st.style.display = 'block';
      st.style.background = j.ok ? 'rgba(45,212,191,0.14)' : 'rgba(248,113,113,0.14)';
      st.style.color = j.ok ? '#5EEAD4' : '#FCA5A5';
      st.textContent = j.ok ? j.message : (j.error || 'Could not send message.');
      if (j.ok) form.reset();
    } catch (_) {
      st.style.display = 'block'; st.style.background = 'rgba(248,113,113,0.14)'; st.style.color = '#FCA5A5'; st.textContent = 'Connection error. Please try again.';
    } finally { btn.disabled = false; }
  });

  // 8. FAQ & Gallery-Aware Lightbox with Close (×) + Left/Right Navigation
  document.querySelectorAll('.cx-fq').forEach(b => b.addEventListener('click', () => b.parentElement.classList.toggle('open')));
  const lb = document.getElementById('cxLb');
  const lbImg = document.getElementById('cxLbImg');
  const lbPrev = document.getElementById('cxLbPrev');
  const lbNext = document.getElementById('cxLbNext');
  const lbCount = document.getElementById('cxLbCount');
  let lbList = [], lbIdx = 0;

  function renderLb() {
    if (!lbList.length) return;
    lbImg.src = lbList[lbIdx];
    const multi = lbList.length > 1;
    lbPrev.classList.toggle('show', multi);
    lbNext.classList.toggle('show', multi);
    lbCount.style.display = multi ? 'block' : 'none';
    lbCount.textContent = (lbIdx + 1) + ' / ' + lbList.length;
  }
  const openLb = (src, group) => {
    if (group) {
      const seen = new Set();
      lbList = [];
      document.querySelectorAll('[data-lb-group="' + group + '"]').forEach(el => {
        const u = el.getAttribute('data-lb');
        if (u && !seen.has(u)) { seen.add(u); lbList.push(u); }
      });
      lbIdx = Math.max(0, lbList.indexOf(src));
    } else {
      lbList = [src]; lbIdx = 0;
    }
    renderLb();
    lb.classList.add('open');
  };
  const closeLb = () => lb.classList.remove('open');
  const stepLb = (delta) => { if (lbList.length < 2) return; lbIdx = (lbIdx + delta + lbList.length) % lbList.length; renderLb(); };

  document.getElementById('cxLbClose').onclick = closeLb;
  lbPrev.onclick = (e) => { e.stopPropagation(); stepLb(-1); };
  lbNext.onclick = (e) => { e.stopPropagation(); stepLb(1); };
  lb.addEventListener('click', (e) => { if (e.target === lb) closeLb(); });
  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-lb]');
    if (t) openLb(t.getAttribute('data-lb'), t.getAttribute('data-lb-group') || '');
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { closeLb(); devModal.classList.remove('open'); }
    else if (lb.classList.contains('open') && e.key === 'ArrowLeft') stepLb(-1);
    else if (lb.classList.contains('open') && e.key === 'ArrowRight') stepLb(1);
  });

  // 9. Scroll Reveals
  const io = new IntersectionObserver((ents) => ents.forEach(en => { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } }), { threshold: 0.12 });
  document.querySelectorAll('.rv').forEach(el => io.observe(el));
});
</script>
<?php require_once __DIR__ . '/includes/global_widgets.php'; ?>
