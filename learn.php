<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/content_data.php';
$activeNav = 'learn';
$pageHeading = 'Learning Modules';
$pageTitle = 'Learning · Sambhav';
$modules = sambhav_learning_modules();
$u = current_user();
$doneMap = [];
if ($u && ($pdo = sambhav_db('sambhav_platform'))) {
    try {
        $stmt = $pdo->prepare("SELECT module_slug, completed FROM learning_progress WHERE user_id = ?");
        $stmt->execute([(int)$u['id']]);
        foreach ($stmt->fetchAll() as $r) $doneMap[$r['module_slug']] = (bool)$r['completed'];
    } catch (Throwable $e) {}
} else {
    $doneMap = ['zero-greetings' => true];
}
$doneCount = count(array_filter($doneMap));
$pct = (int)round(($doneCount / max(1, count($modules))) * 100);

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/app_shell_start.php';
?>

<!-- Clean Progress Header -->
<section class="card" style="margin-bottom:22px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:20px;padding:24px 26px;background:linear-gradient(120deg,rgba(45,212,191,0.09),var(--surface) 58%,rgba(139,92,246,0.09))">
  <div style="max-width:600px">
    <span class="pill pill-teal" style="margin-bottom:10px">Structured ISL Pathway</span>
    <h1 style="margin:0 0 6px;font-size:1.55rem;font-weight:800;letter-spacing:-0.02em">Indian Sign Language Learning</h1>
    <p style="margin:0;color:var(--text-muted);font-size:0.92rem;line-height:1.55">Step-by-step visual modules for beginners, families, students, and educators. Practice each sign live with the 3D interpreter and test fluency on camera.</p>
  </div>
  <div style="min-width:240px">
    <div style="display:flex;justify-content:space-between;font-size:0.82rem;font-weight:700;margin-bottom:8px">
      <span style="color:var(--text-muted)">Completion Progress</span>
      <span id="learnPctLabel" style="color:var(--teal)"><?php echo $pct; ?>% (<?php echo $doneCount; ?>/<?php echo count($modules); ?>)</span>
    </div>
    <div class="progress-track"><div class="progress-fill" id="learnPctBar" style="width:<?php echo $pct; ?>%"></div></div>
  </div>
</section>

<!-- Visual Photo-Backed Module Grid -->
<div class="grid-3" style="gap:20px">
  <?php foreach ($modules as $m):
    $isDone = !empty($doneMap[$m['slug']]);
  ?>
    <article class="card card-hover media-card">
      <div class="media-card-img">
        <img src="<?php echo e(app_url($m['img'])); ?>" alt="<?php echo e($m['title']); ?>" loading="lazy">
        <div style="position:absolute;top:12px;left:12px;right:12px;display:flex;justify-content:space-between;align-items:center">
          <span class="pill" style="background:rgba(6,10,18,0.82);backdrop-filter:blur(8px);color:#F1F5F9;border:1px solid rgba(255,255,255,0.14)"><?php echo e($m['level']); ?></span>
          <span class="pill <?php echo $isDone?'pill-teal':'pill-neutral'; ?>" style="backdrop-filter:blur(8px)" data-done-badge="<?php echo e($m['slug']); ?>"><?php echo $isDone?'Completed':$m['duration']; ?></span>
        </div>
      </div>
      <div class="media-card-body">
        <h2 style="margin:0;font-size:1.12rem;font-weight:750;letter-spacing:-0.01em"><?php echo e($m['title']); ?></h2>
        <p style="margin:0;font-size:0.86rem;color:var(--text-muted);line-height:1.5;flex:1"><?php echo e($m['desc']); ?></p>
        <div style="display:flex;gap:14px;font-size:0.76rem;color:var(--text-soft);font-weight:600;padding-top:4px;border-top:1px solid var(--border)">
          <span><?php echo count($m['signs']); ?> guided signs</span>
          <span><?php echo e($m['duration']); ?></span>
        </div>
        <div style="display:flex;gap:8px;margin-top:4px">
          <button type="button" class="btn btn-sm btn-primary" style="flex:1" data-open-module='<?php echo e(json_encode($m)); ?>'><?php echo ic('play', 14); ?> Start Practice</button>
          <button type="button" class="btn btn-sm btn-outline" data-toggle-done="<?php echo e($m['slug']); ?>"><?php echo $isDone?'Undo':'Complete'; ?></button>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</div>

<!-- Interactive Practice Modal -->
<div class="modal-backdrop" id="practiceModal" role="dialog" aria-modal="true">
  <div class="modal-panel" style="max-width:940px">
    <div class="modal-head">
      <div>
        <div style="font-weight:800;font-size:1.08rem" id="pmTitle">Module Practice</div>
        <div style="font-size:0.8rem;color:var(--text-muted)">Select any word or letter below to watch the live 3D demonstration</div>
      </div>
      <button type="button" class="btn-icon" data-close-modal><?php echo ic('x', 18); ?></button>
    </div>
    <div class="modal-body" style="display:grid;grid-template-columns:1.1fr 0.9fr;gap:20px;align-items:start">
      <div class="avatar-stage" style="height:410px;background:#070B14">
        <iframe id="learnAvatar" data-avatar-sync src="<?php echo e(app_url('sambhav-avatar/embed.php?bg=dark&compact=1')); ?>" title="ISL Sign Interpreter"></iframe>
      </div>
      <div style="display:flex;flex-direction:column;gap:14px">
        <div>
          <strong style="font-size:0.82rem;text-transform:uppercase;letter-spacing:0.06em;color:var(--text-soft);display:block;margin-bottom:10px">Signs in This Module</strong>
          <div id="pmChips" style="display:flex;flex-wrap:wrap;gap:8px"></div>
        </div>
        <div class="card card-soft" style="padding:14px">
          <div style="font-size:0.78rem;font-weight:700;margin-bottom:8px;color:var(--text-muted)">Demonstration Speed</div>
          <input type="range" id="pmSpeed" min="0.05" max="0.18" step="0.01" value="0.09" style="width:100%;accent-color:var(--teal)">
          <div style="display:flex;justify-content:space-between;font-size:0.72rem;color:var(--text-soft);margin-top:4px"><span>Guided</span><span>Standard</span><span>Brisk</span></div>
        </div>
        <button type="button" id="pmPlayAll" class="btn btn-primary" style="width:100%"><?php echo ic('play', 16); ?> Play Sequence</button>
        <a href="<?php echo e(app_url('translate.php?mode=sign')); ?>" class="btn btn-outline" style="width:100%"><?php echo ic('cam', 15); ?> Practice with Camera</a>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const modal = document.getElementById('practiceModal');
  const pmTitle = document.getElementById('pmTitle');
  const pmChips = document.getElementById('pmChips');
  const learnAvatar = document.getElementById('learnAvatar');
  const totalMods = <?php echo count($modules); ?>;
  let activeSigns = [];

  document.querySelectorAll('[data-open-module]').forEach(btn => {
    btn.addEventListener('click', () => {
      const m = JSON.parse(btn.getAttribute('data-open-module'));
      activeSigns = m.signs || [];
      pmTitle.textContent = m.level + ' · ' + m.title;
      pmChips.innerHTML = '';
      activeSigns.forEach((s, i) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'chip-btn';
        b.textContent = s.term;
        b.onclick = () => {
          pmChips.querySelectorAll('.chip-btn').forEach(x => x.classList.remove('active'));
          b.classList.add('active');
          Sambhav.sendToAvatar(learnAvatar, { type: 'playSingle', term: s.term, category: s.cat });
        };
        pmChips.appendChild(b);
        if (i === 0) setTimeout(() => b.click(), 520);
      });
      modal.classList.add('open');
    });
  });

  document.getElementById('pmSpeed').addEventListener('input', (e) => {
    Sambhav.sendToAvatar(learnAvatar, { type: 'setSpeed', speed: parseFloat(e.target.value) });
  });
  document.getElementById('pmPlayAll').addEventListener('click', () => {
    if (!activeSigns.length) return;
    Sambhav.sendToAvatar(learnAvatar, { type: 'signText', text: activeSigns.map(s => s.term).join(' '), clear: true });
  });

  document.querySelectorAll('[data-toggle-done]').forEach(btn => {
    btn.addEventListener('click', async () => {
      const slug = btn.getAttribute('data-toggle-done');
      const badge = document.querySelector('[data-done-badge="' + slug + '"]');
      const nowDone = !badge.classList.contains('pill-teal');
      badge.className = 'pill ' + (nowDone ? 'pill-teal' : 'pill-neutral');
      badge.textContent = nowDone ? 'Completed' : 'Pending';
      btn.textContent = nowDone ? 'Undo' : 'Complete';

      const doneNow = document.querySelectorAll('[data-done-badge].pill-teal').length;
      const pct = Math.round((doneNow / Math.max(1, totalMods)) * 100);
      document.getElementById('learnPctLabel').textContent = pct + '% (' + doneNow + '/' + totalMods + ')';
      document.getElementById('learnPctBar').style.width = pct + '%';

      try {
        const r = await fetch('api/progress.php?action=toggle', {
          method: 'POST', headers: {'Content-Type':'application/json'},
          body: JSON.stringify({ module_slug: slug, completed: nowDone ? 1 : 0 })
        });
        const j = await r.json();
        Sambhav.toast(j.ok ? (nowDone ? 'Module marked complete' : 'Progress updated') : 'Sign in to save progress');
      } catch (_) {}
    });
  });
});
</script>
<?php require_once __DIR__ . '/includes/app_shell_end.php'; ?>
