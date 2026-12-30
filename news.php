<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/content_data.php';
$activeNav = 'news';
$pageHeading = 'Accessibility News';
$pageTitle = 'News · Sambhav';
$articles = sambhav_news_articles();
$openId = (int)($_GET['article'] ?? 0);
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/app_shell_start.php';

function news_banner_style(string $cat): array {
    return match ($cat) {
        'Policy'     => ['from' => '#0f3f4a', 'to' => '#1e2948', 'icon' => 'shield', 'accent' => '#2DD4BF'],
        'Education'  => ['from' => '#133b42', 'to' => '#261e4a', 'icon' => 'book',   'accent' => '#5EEAD4'],
        'Healthcare' => ['from' => '#103744', 'to' => '#192c46', 'icon' => 'hand',   'accent' => '#34D399'],
        default      => ['from' => '#1f2347', 'to' => '#113842', 'icon' => 'globe',  'accent' => '#A78BFA'],
    };
}
?>
<section style="margin-bottom:24px;display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:14px">
  <div>
    <h1 style="margin:0 0 6px;font-size:1.58rem;font-weight:800;letter-spacing:-0.02em">Accessibility &amp; ISL News</h1>
    <p style="margin:0;color:var(--text-muted);font-size:0.92rem">Explore policy, education, and community updates with multilingual voice briefings and live sign interpretation.</p>
  </div>
  <div style="display:flex;gap:6px;flex-wrap:wrap">
    <button type="button" class="chip-btn active" data-news-cat="all">All</button>
    <button type="button" class="chip-btn" data-news-cat="Policy">Policy</button>
    <button type="button" class="chip-btn" data-news-cat="Education">Education</button>
    <button type="button" class="chip-btn" data-news-cat="Healthcare">Healthcare</button>
    <button type="button" class="chip-btn" data-news-cat="Community">Community</button>
  </div>
</section>

<!-- Editorial Cards with Clean Graphic Headers (Zero Wrong Photos!) -->
<div class="grid-2" style="gap:20px">
  <?php foreach ($articles as $a): $st = news_banner_style($a['category']); ?>
    <article class="card card-hover media-card" data-article-cat="<?php echo e($a['category']); ?>">
      <div style="position:relative;padding:20px 22px;background:linear-gradient(135deg,<?php echo $st['from']; ?>,<?php echo $st['to']; ?>);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:14px;overflow:hidden">
        <div style="display:flex;align-items:center;gap:14px;min-width:0">
          <img src="<?php echo e(app_url($a['img'])); ?>" alt="" style="width:72px;height:56px;border-radius:12px;object-fit:cover;border:1.5px solid rgba(255,255,255,0.22);box-shadow:0 6px 16px rgba(0,0,0,0.32);flex-shrink:0">
          <div style="min-width:0">
            <span class="pill" style="background:rgba(6,10,18,0.55);color:<?php echo $st['accent']; ?>;border:1px solid rgba(255,255,255,0.16);margin-bottom:6px"><?php echo e($a['category']); ?></span>
            <div style="font-size:0.76rem;color:rgba(241,245,249,0.82);font-weight:600"><?php echo e($a['date']); ?> · <?php echo e($a['read']); ?></div>
          </div>
        </div>
        <div style="width:44px;height:44px;border-radius:12px;background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.16);color:<?php echo $st['accent']; ?>;display:grid;place-items:center;flex-shrink:0">
          <?php echo ic($st['icon'], 20); ?>
        </div>
      </div>
      <div class="media-card-body">
        <h2 style="margin:0;font-size:1.15rem;font-weight:750;line-height:1.35"><?php echo e($a['title']); ?></h2>
        <p style="margin:0;color:var(--text-muted);font-size:0.88rem;line-height:1.58;flex:1"><?php echo e($a['summary']); ?></p>
        <div style="padding-top:8px">
          <button type="button" class="btn btn-sm btn-primary" data-read-article='<?php echo e(json_encode($a)); ?>'>Read &amp; Compare Voices →</button>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</div>

<!-- Balanced Non-Overlapping Reader + Voice Comparison + Live Sign Modal -->
<div class="modal-backdrop" id="newsModal" role="dialog" aria-modal="true">
  <div class="modal-panel" style="max-width:1040px">
    <div class="modal-head">
      <div style="min-width:0">
        <span class="pill pill-teal" id="nmCat">News</span>
        <div style="font-weight:800;font-size:1.08rem;margin-top:6px" id="nmTitle">Article</div>
      </div>
      <button type="button" class="btn-icon" data-close-modal><?php echo ic('x', 18); ?></button>
    </div>
    <div class="modal-body" id="nmGrid" style="display:grid;grid-template-columns:1.2fr 0.8fr;gap:22px;align-items:start">
      <div style="min-width:0;display:flex;flex-direction:column;gap:14px">
        <p id="nmBody" style="font-size:0.96rem;line-height:1.72;margin:0;color:var(--text)"></p>

        <div class="card card-soft" style="padding:16px;display:flex;flex-direction:column;gap:10px">
          <div style="font-size:0.74rem;font-weight:750;text-transform:uppercase;letter-spacing:0.07em;color:var(--teal)">Voice Briefings (EN · HI)</div>
          <div style="display:flex;flex-direction:column;gap:8px">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:10px;background:var(--surface);border:1px solid var(--border)">
              <div style="min-width:0"><strong style="font-size:0.82rem;display:block">English</strong><div id="nmBriefEn" style="font-size:0.78rem;color:var(--text-muted);line-height:1.4"></div></div>
              <button type="button" class="btn btn-sm btn-outline" style="flex-shrink:0" id="nmSpeakEn"><?php echo ic('volume', 13); ?> Play</button>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:10px;background:var(--surface);border:1px solid var(--border)">
              <div style="min-width:0"><strong style="font-size:0.82rem;display:block">हिन्दी (Hindi)</strong><div id="nmBriefHi" style="font-size:0.78rem;color:var(--text-muted);line-height:1.4"></div></div>
              <button type="button" class="btn btn-sm btn-outline" style="flex-shrink:0" id="nmSpeakHi"><?php echo ic('volume', 13); ?> Play</button>
            </div>
          </div>
          <div style="display:flex;gap:8px;margin-top:4px;flex-wrap:wrap">
            <button type="button" id="nmSignBtn" class="btn btn-sm btn-primary"><?php echo ic('play', 14); ?> Sign Summary</button>
            <button type="button" id="nmStopBtn" class="btn btn-sm btn-ghost">Stop All</button>
          </div>
        </div>
      </div>

      <div style="min-width:0">
        <div class="avatar-stage" style="height:360px;background:#070B14">
          <iframe id="newsAvatar" data-avatar-sync src="<?php echo e(app_url('sambhav-avatar/embed.php?bg=dark&compact=1')); ?>" title="ISL Sign Interpreter"></iframe>
        </div>
        <div style="margin-top:12px;display:flex;align-items:center;justify-content:space-between;font-size:0.78rem;color:var(--text-muted)">
          <span>Signing Pace</span>
          <input type="range" id="nmSpeed" min="0.06" max="0.20" step="0.01" value="0.10" style="width:130px;accent-color:var(--teal)">
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const modal = document.getElementById('newsModal');
  const av = document.getElementById('newsAvatar');
  const nmGrid = document.getElementById('nmGrid');
  let curArticle = null;

  const syncGrid = () => { nmGrid.style.gridTemplateColumns = window.innerWidth < 860 ? '1fr' : '1.2fr 0.8fr'; };
  window.addEventListener('resize', syncGrid); syncGrid();

  document.querySelectorAll('[data-news-cat]').forEach(btn => {
    btn.addEventListener('click', () => {
      const cat = btn.getAttribute('data-news-cat');
      document.querySelectorAll('[data-news-cat]').forEach(b => b.classList.toggle('active', b === btn));
      document.querySelectorAll('[data-article-cat]').forEach(card => {
        card.style.display = (cat === 'all' || card.getAttribute('data-article-cat') === cat) ? 'flex' : 'none';
      });
    });
  });

  function openArticle(a) {
    curArticle = a;
    document.getElementById('nmCat').textContent = a.category + ' · ' + a.date;
    document.getElementById('nmTitle').textContent = a.title;
    document.getElementById('nmBody').textContent = a.body;
    document.getElementById('nmBriefEn').textContent = a.summary;
    document.getElementById('nmBriefHi').textContent = a.brief_hi || a.summary;
    syncGrid();
    modal.classList.add('open');
  }
  document.querySelectorAll('[data-read-article]').forEach(btn => {
    btn.addEventListener('click', () => openArticle(JSON.parse(btn.getAttribute('data-read-article'))));
  });
  document.getElementById('nmSpeakEn').onclick = () => curArticle && Sambhav.speak(curArticle.summary, 'en-IN');
  document.getElementById('nmSpeakHi').onclick = () => curArticle && Sambhav.speak(curArticle.brief_hi || curArticle.summary, 'hi-IN');
  document.getElementById('nmSignBtn').onclick = () => curArticle && Sambhav.sendToAvatar(av, { type: 'signText', text: curArticle.summary, clear: true });
  document.getElementById('nmStopBtn').onclick = () => { Sambhav.stopSpeak(); Sambhav.sendToAvatar(av, { type: 'resetPose' }); };
  document.getElementById('nmSpeed').oninput = (e) => Sambhav.sendToAvatar(av, { type: 'setSpeed', speed: parseFloat(e.target.value) });

  <?php if ($openId > 0): foreach ($articles as $a): if ($a['id'] === $openId): ?>
    openArticle(<?php echo json_encode($a); ?>);
  <?php break; endif; endforeach; endif; ?>
});
</script>
<?php require_once __DIR__ . '/includes/app_shell_end.php'; ?>
