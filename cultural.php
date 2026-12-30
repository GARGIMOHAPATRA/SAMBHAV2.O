<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/content_data.php';
$activeNav = 'cultural';
$pageHeading = 'Cultural Heritage';
$pageTitle = 'Cultural Heritage · Sambhav';
$works = sambhav_cultural_works();
$selectedSlug = $_GET['work'] ?? 'jana-gana-mana';
$selected = $works[0];
foreach ($works as $w) { if ($w['slug'] === $selectedSlug) { $selected = $w; break; } }
$isSpellMode = ($selected['mode'] ?? 'sign') === 'respectful_spell';

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/app_shell_start.php';
?>

<!-- Clean Header -->
<section class="card" style="margin-bottom:22px;padding:22px 26px;background:linear-gradient(120deg,rgba(45,212,191,0.08),var(--surface) 58%,rgba(139,92,246,0.08))">
  <span class="pill pill-violet" style="margin-bottom:8px">Cultural Heritage in ISL</span>
  <h1 style="margin:0 0 6px;font-size:1.52rem;font-weight:800;letter-spacing:-0.02em">National Anthems, Values &amp; Pledge</h1>
  <p style="margin:0;color:var(--text-muted);font-size:0.9rem;max-width:740px;line-height:1.55">Follow India’s national works visually at your own pace. Anthems and classical songs use accurate letter-by-letter fingerspelling to preserve every word respectfully.</p>
</section>

<!-- Visual Photo-Backed Work Selectors -->
<div class="grid-4" style="margin-bottom:22px;gap:16px">
  <?php foreach ($works as $w): $active = $w['slug'] === $selected['slug']; ?>
    <a href="<?php echo e(app_url('cultural.php?work=' . urlencode($w['slug']))); ?>" class="card card-hover media-card" style="<?php echo $active ? 'border:1.5px solid var(--teal);box-shadow:0 0 0 3px var(--teal-soft)' : ''; ?>">
      <div class="media-card-img" style="aspect-ratio:16/10">
        <img src="<?php echo e(app_url($w['img'])); ?>" alt="<?php echo e($w['title']); ?>" loading="lazy">
        <div style="position:absolute;top:10px;left:10px">
          <span class="pill" style="background:rgba(6,10,18,0.84);backdrop-filter:blur(8px);color:#F1F5F9;border:1px solid rgba(255,255,255,0.14);font-size:0.65rem"><?php echo e($w['badge']); ?></span>
        </div>
      </div>
      <div class="media-card-body" style="padding:14px 16px;gap:4px">
        <div style="font-weight:750;font-size:0.96rem;color:<?php echo $active ? 'var(--teal)' : 'var(--text)'; ?>"><?php echo e($w['title']); ?></div>
        <div style="font-size:0.76rem;color:var(--text-muted)"><?php echo e($w['author']); ?></div>
      </div>
    </a>
  <?php endforeach; ?>
</div>

<!-- Side-by-Side Interactive Stanzas + 3D Interpreter -->
<div class="grid-2" style="grid-template-columns:1.05fr 0.95fr;gap:20px;align-items:start">
  <div class="card" style="padding:22px">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:16px;flex-wrap:wrap">
      <div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px">
          <h2 style="margin:0;font-size:1.25rem;font-weight:800"><?php echo e($selected['title']); ?></h2>
          <span class="pill <?php echo $isSpellMode ? 'pill-violet' : 'pill-teal'; ?>"><?php echo $isSpellMode ? 'Respectful Fingerspell' : 'Phrase & Word ISL'; ?></span>
        </div>
        <div style="font-size:0.82rem;color:var(--text-muted)"><?php echo e($selected['desc']); ?></div>
      </div>
      <button type="button" id="playWorkBtn" class="btn btn-sm btn-primary"><?php echo ic('play', 14); ?> Play All</button>
    </div>

    <div style="display:grid;grid-template-columns:1fr;gap:12px" id="stanzasContainer">
      <?php foreach ($selected['stanzas'] as $st): ?>
        <div class="card card-soft" style="padding:12px 15px;border-left:2.5px solid var(--teal)">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
            <span style="font-size:0.7rem;font-weight:700;text-transform:uppercase;color:var(--teal);letter-spacing:0.08em"><?php echo e($st['label']); ?></span>
            <button type="button" class="chip-btn" style="padding:3px 10px;font-size:0.72rem" data-play-line="<?php echo e(implode(' ', $st['lines'])); ?>">Play</button>
          </div>
          <div style="display:flex;flex-wrap:wrap;gap:6px">
            <?php foreach ($st['lines'] as $line):
              foreach (preg_split('/\s+/', trim($line)) as $word): if ($word === '') continue; ?>
                <button type="button" class="chip-btn" data-word-chip="<?php echo e($word); ?>"><?php echo e($word); ?></button>
              <?php endforeach;
            endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Sticky 3D Sign Interpreter -->
  <div class="card" style="padding:18px;position:sticky;top:82px">
    <div class="avatar-stage" style="height:430px;margin-bottom:14px;background:linear-gradient(155deg,#c8ede8,#e6dff5,#fbe7cc)">
      <iframe id="culturalAvatar" data-avatar-sync src="<?php echo e(app_url('sambhav-avatar/embed.php?bg=cultural&compact=1')); ?>" title="ISL Sign Interpreter"></iframe>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
      <div>
        <div style="font-size:0.68rem;font-weight:700;color:var(--text-soft);text-transform:uppercase;letter-spacing:0.08em">Active Word</div>
        <div id="curWordLabel" style="font-weight:800;font-size:1.12rem;color:var(--teal)">Ready</div>
      </div>
      <div style="display:flex;align-items:center;gap:6px">
        <span style="font-size:0.75rem;color:var(--text-muted);font-weight:600">Pace</span>
        <input type="range" id="culturalSpeed" min="0.06" max="0.20" step="0.01" value="0.10" style="width:120px;accent-color:var(--teal)">
        <button type="button" id="stopCulturalBtn" class="btn btn-sm btn-outline">Stop</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const frame = document.getElementById('culturalAvatar');
  const curLabel = document.getElementById('curWordLabel');
  const wordChips = Array.from(document.querySelectorAll('[data-word-chip]'));
  const RESPECTFUL_SPELL = <?php echo $isSpellMode ? 'true' : 'false'; ?>;
  let seqTimer = null;
  let speedVal = 0.10;

  function stopSeq() {
    clearTimeout(seqTimer);
    seqTimer = null;
    Sambhav.sendToAvatar(frame, { type: 'resetPose' });
  }

  function sendContent(text) {
    if (RESPECTFUL_SPELL) {
      Sambhav.sendToAvatar(frame, { type: 'forceFingerspell', text: text });
    } else {
      Sambhav.sendToAvatar(frame, { type: 'signText', text: text, clear: true });
    }
  }

  function highlightAndPlay(btn) {
    wordChips.forEach(c => c.classList.remove('active'));
    btn.classList.add('active');
    const w = btn.getAttribute('data-word-chip');
    curLabel.textContent = w.toUpperCase();
    sendContent(w);
    return w;
  }

  wordChips.forEach(b => b.addEventListener('click', () => {
    stopSeq();
    highlightAndPlay(b);
  }));

  document.querySelectorAll('[data-play-line]').forEach(b => {
    b.addEventListener('click', () => {
      stopSeq();
      const txt = b.getAttribute('data-play-line');
      curLabel.textContent = txt.slice(0, 28) + (txt.length > 28 ? '…' : '');
      sendContent(txt);
    });
  });

  document.getElementById('playWorkBtn').addEventListener('click', () => {
    stopSeq();
    let i = 0;
    function nextWord() {
      if (i >= wordChips.length) {
        curLabel.textContent = 'Completed';
        return;
      }
      const w = highlightAndPlay(wordChips[i++]);
      const speedFactor = 0.10 / Math.max(0.05, speedVal);
      const waitMs = RESPECTFUL_SPELL
        ? Math.max(1900, Math.round(w.length * 460 * speedFactor))
        : Math.max(1800, Math.round(2400 * speedFactor));
      seqTimer = setTimeout(nextWord, waitMs);
    }
    if (wordChips.length) nextWord();
  });

  document.getElementById('stopCulturalBtn').addEventListener('click', () => {
    stopSeq();
    curLabel.textContent = 'Stopped';
  });

  document.getElementById('culturalSpeed').addEventListener('input', (e) => {
    speedVal = parseFloat(e.target.value);
    Sambhav.sendToAvatar(frame, { type: 'setSpeed', speed: speedVal });
  });
});
</script>
<?php require_once __DIR__ . '/includes/app_shell_end.php'; ?>
