<?php
require_once __DIR__ . '/config/app.php';
$activeNav = 'dictionary';
$pageHeading = 'Sign Dictionary';
$pageTitle = 'Sign Dictionary · Sambhav';

$avatarSigns = [];
if ($avDb = sambhav_db('sambhav_avatar')) {
    try {
        $avatarSigns = $avDb->query("SELECT term, category, description FROM sign_dictionary WHERE term <> 'DEFAULT_POSE' ORDER BY FIELD(category,'PHRASE','WORD','ALPHABET'), term ASC")->fetchAll();
    } catch (Throwable $e) {}
}
$recogLabels = get_sign_recognition_labels();

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/app_shell_start.php';
?>
<div class="grid-2" style="grid-template-columns:1.18fr 0.82fr;gap:20px;align-items:start">
  <!-- Left Searchable Sign Library -->
  <div>
    <div class="card" style="padding:14px 16px;margin-bottom:16px;display:flex;flex-wrap:wrap;gap:10px;align-items:center">
      <div style="position:relative;flex:1;min-width:200px">
        <input type="text" id="dictSearch" class="input" placeholder="Search phrases, words, or letters…">
      </div>
      <div style="display:flex;gap:6px;flex-wrap:wrap">
        <button type="button" class="chip-btn active" data-dcat="ALL">All</button>
        <button type="button" class="chip-btn" data-dcat="PHRASE">Phrases</button>
        <button type="button" class="chip-btn" data-dcat="WORD">Words</button>
        <button type="button" class="chip-btn" data-dcat="ALPHABET">A–Z</button>
      </div>
    </div>

    <div class="grid-3" id="dictGrid" style="gap:12px;max-height:520px;overflow-y:auto;padding-right:4px;margin-bottom:20px">
      <?php foreach ($avatarSigns as $s): ?>
        <button type="button" class="card card-hover" data-term="<?php echo e($s['term']); ?>" data-cat="<?php echo e($s['category']); ?>" data-desc="<?php echo e($s['description']); ?>" style="padding:14px;text-align:left;cursor:pointer">
          <span class="pill <?php echo $s['category']==='PHRASE'?'pill-teal':($s['category']==='ALPHABET'?'pill-violet':'pill-neutral'); ?>" style="font-size:0.64rem;padding:2px 8px;margin-bottom:7px"><?php echo e($s['category']); ?></span>
          <div style="font-weight:750;font-size:0.94rem;color:var(--text)"><?php echo e($s['term']); ?></div>
          <div style="font-size:0.74rem;color:var(--text-muted);margin-top:4px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden"><?php echo e($s['description'] ?: 'Select to view 3D sign'); ?></div>
        </button>
      <?php endforeach; ?>
    </div>

    <!-- Extended Recognition Vocabulary -->
    <section class="card" style="padding:18px">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px">
        <div>
          <h2 style="margin:0;font-size:1rem;font-weight:750">Extended Vocabulary</h2>
          <p style="margin:2px 0 0;font-size:0.78rem;color:var(--text-muted)">Words without a dedicated gesture automatically play as letter-by-letter fingerspelling.</p>
        </div>
        <a href="<?php echo e(app_url('translate.php?mode=sign')); ?>" class="btn btn-sm btn-outline"><?php echo ic('cam', 14); ?> Practice on Camera</a>
      </div>
      <div style="display:flex;flex-wrap:wrap;gap:6px;max-height:190px;overflow-y:auto;padding-right:4px">
        <?php foreach ($recogLabels as $lbl): ?>
          <button type="button" class="chip-btn" style="font-size:0.73rem;padding:5px 10px" data-recog-chip="<?php echo e($lbl); ?>"><?php echo e(str_replace('_',' ', $lbl)); ?></button>
        <?php endforeach; ?>
      </div>
    </section>
  </div>

  <!-- Right Sticky 3D Preview -->
  <div class="card" style="padding:18px;position:sticky;top:82px">
    <div style="font-size:0.7rem;font-weight:700;color:var(--text-soft);text-transform:uppercase;letter-spacing:0.08em;margin-bottom:6px">Live Sign Preview</div>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:4px">
      <div id="dPreviewTerm" style="font-size:1.22rem;font-weight:800;color:var(--teal)">NAMASTE</div>
      <span id="dPreviewMode" class="pill pill-teal" style="font-size:0.68rem">3D Sign</span>
    </div>
    <div id="dPreviewDesc" style="font-size:0.82rem;color:var(--text-muted);margin-bottom:12px;line-height:1.48">Choose any entry on the left to watch it demonstrated live.</div>
    <div class="avatar-stage" style="height:390px;margin-bottom:14px;background:#070B14">
      <iframe id="dictAvatar" data-avatar-sync src="<?php echo e(app_url('sambhav-avatar/embed.php?bg=dark&compact=1&greeting=NAMASTE')); ?>" title="ISL Sign Interpreter"></iframe>
    </div>
    <div style="display:flex;gap:8px">
      <button type="button" id="dReplayBtn" class="btn btn-sm btn-primary" style="flex:1"><?php echo ic('play', 14); ?> Replay</button>
      <button type="button" id="dSpellBtn" class="btn btn-sm btn-violet">Spell A–Z</button>
      <button type="button" id="dResetBtn" class="btn btn-sm btn-outline">Reset</button>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const frame = document.getElementById('dictAvatar');
  const pTerm = document.getElementById('dPreviewTerm');
  const pDesc = document.getElementById('dPreviewDesc');
  const pMode = document.getElementById('dPreviewMode');
  const search = document.getElementById('dictSearch');
  let curCat = 'ALL', lastSel = { term: 'NAMASTE', cat: 'WORD', isRecog: false };

  window.addEventListener('message', (ev) => {
    const d = ev.data;
    if (!d || d.source !== 'sambhav-avatar' || d.type !== 'gloss' || !d.data) return;
    const hasMatch = Array.isArray(d.data.matched) && d.data.matched.length > 0;
    const hasSpell = Array.isArray(d.data.fingerspelled) && d.data.fingerspelled.length > 0;
    if (hasMatch) {
      pMode.className = 'pill pill-teal';
      pMode.textContent = '3D Sign';
    } else if (hasSpell) {
      pMode.className = 'pill pill-violet';
      pMode.textContent = 'Fingerspell';
    }
  });

  function filter() {
    const q = search.value.trim().toLowerCase();
    document.querySelectorAll('#dictGrid [data-term]').forEach(el => {
      const okCat = curCat === 'ALL' || el.getAttribute('data-cat') === curCat;
      const okQ = !q || el.getAttribute('data-term').toLowerCase().includes(q) || (el.getAttribute('data-desc')||'').toLowerCase().includes(q);
      el.style.display = (okCat && okQ) ? 'block' : 'none';
    });
  }
  search.addEventListener('input', filter);
  document.querySelectorAll('[data-dcat]').forEach(b => {
    b.addEventListener('click', () => {
      curCat = b.getAttribute('data-dcat');
      document.querySelectorAll('[data-dcat]').forEach(x => x.classList.toggle('active', x === b));
      filter();
    });
  });

  document.querySelectorAll('#dictGrid [data-term]').forEach(el => {
    el.addEventListener('click', () => {
      const t = el.getAttribute('data-term'), c = el.getAttribute('data-cat'), d = el.getAttribute('data-desc');
      lastSel = { term: t, cat: c, isRecog: false };
      pTerm.textContent = t;
      pDesc.textContent = d || 'Live 3D sign demonstration.';
      pMode.className = 'pill pill-teal';
      pMode.textContent = 'Playing';
      Sambhav.sendToAvatar(frame, { type: 'playSingle', term: t, category: c });
    });
  });
  document.querySelectorAll('[data-recog-chip]').forEach(el => {
    el.addEventListener('click', () => {
      const t = el.getAttribute('data-recog-chip').replace(/_/g,' ');
      lastSel = { term: t, cat: 'WORD', isRecog: true };
      pTerm.textContent = t.toUpperCase();
      pDesc.textContent = 'Plays the matching sign when available, or fingerspells clearly letter-by-letter.';
      pMode.className = 'pill pill-violet';
      pMode.textContent = 'Playing';
      Sambhav.sendToAvatar(frame, { type: 'signText', text: t, clear: true });
    });
  });
  document.getElementById('dReplayBtn').onclick = () => {
    if (lastSel.isRecog) Sambhav.sendToAvatar(frame, { type: 'signText', text: lastSel.term, clear: true });
    else Sambhav.sendToAvatar(frame, { type: 'playSingle', term: lastSel.term, category: lastSel.cat });
  };
  document.getElementById('dSpellBtn').onclick = () => {
    pMode.className = 'pill pill-violet';
    pMode.textContent = 'Fingerspell';
    Sambhav.sendToAvatar(frame, { type: 'forceFingerspell', text: lastSel.term });
  };
  document.getElementById('dResetBtn').onclick = () => Sambhav.sendToAvatar(frame, { type: 'resetPose' });
});
</script>
<?php require_once __DIR__ . '/includes/app_shell_end.php'; ?>
