<?php
require_once __DIR__ . '/config/app.php';
$activeNav = 'profile';
$pageHeading = 'Account & Preferences';
$pageTitle = 'Account · Sambhav';
$u = current_user();
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/app_shell_start.php';
?>
<?php if (!$u): ?>
  <div class="card" style="max-width:500px;margin:48px auto;text-align:center;padding:38px 32px">
    <div style="width:58px;height:58px;border-radius:16px;background:var(--teal-soft);color:var(--teal);display:grid;place-items:center;margin:0 auto 16px"><?php echo ic('user', 26); ?></div>
    <h2 style="margin:0 0 8px;font-size:1.3rem;font-weight:800">Personalize Your Workspace</h2>
    <p style="color:var(--text-muted);margin:0 0 22px;font-size:0.9rem;line-height:1.55">Sign in to save your preferred language, display accessibility profile, learning progress, and recent video calls.</p>
    <a href="<?php echo e(app_url('auth.php')); ?>" class="btn btn-primary">Sign In / Create Account <?php echo ic('arrow_r', 15); ?></a>
  </div>
<?php else: ?>
<div class="grid-2" style="gap:22px;align-items:start">
  <!-- Identity & Settings -->
  <div class="card" style="display:flex;flex-direction:column;gap:20px;padding:24px">
    <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap">
      <div class="avatar-circle" id="profAvatarCircle" style="width:74px;height:74px;font-size:1.65rem">
        <?php if (!empty($u['avatar_photo']) && is_file(__DIR__ . '/' . $u['avatar_photo'])): ?>
          <img src="<?php echo e(app_url($u['avatar_photo'])); ?>" alt="<?php echo e($u['full_name']); ?>">
        <?php else: echo e(user_initials($u['full_name'])); endif; ?>
      </div>
      <div>
        <div style="font-weight:800;font-size:1.12rem"><?php echo e($u['full_name']); ?></div>
        <div style="font-size:0.84rem;color:var(--text-muted);margin-bottom:10px"><?php echo e($u['email']); ?></div>
        <label class="btn btn-sm btn-outline" style="cursor:pointer">
          Change Photo
          <input type="file" id="photoInput" accept="image/png,image/jpeg,image/webp" style="display:none">
        </label>
      </div>
    </div>

    <hr style="border:0;border-top:1px solid var(--border);width:100%;margin:0">

    <form id="profileForm" style="display:flex;flex-direction:column;gap:14px">
      <h2 style="margin:0;font-size:1rem;font-weight:750">Account &amp; Communication Settings</h2>
      <div>
        <label class="label">Full Name</label>
        <input type="text" name="full_name" class="input" value="<?php echo e($u['full_name']); ?>" required>
      </div>
      <div class="grid-2" style="gap:12px">
        <div>
          <label class="label">Communication Profile</label>
          <select name="role_profile" class="select">
            <?php foreach (['deaf'=>'Deaf User','hard_of_hearing'=>'Hard of Hearing','non_speaking'=>'Non-speaking','kid_learner'=>'Young Learner','educator'=>'Parent / Educator','hearing_ally'=>'Hearing Ally','other'=>'Other'] as $k=>$v): ?>
              <option value="<?php echo $k; ?>" <?php echo $u['role_profile']===$k?'selected':''; ?>><?php echo $v; ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="label">Preferred Language</label>
          <select name="preferred_lang" class="select">
            <option value="en" <?php echo $u['preferred_lang']==='en'?'selected':''; ?>>English</option>
            <option value="hi" <?php echo $u['preferred_lang']==='hi'?'selected':''; ?>>हिन्दी (Hindi)</option>
          </select>
        </div>
      </div>
      <div class="grid-2" style="gap:12px">
        <div>
          <label class="label">Default Translation View</label>
          <select name="default_comm_mode" class="select">
            <option value="text_to_isl" <?php echo ($u['default_comm_mode']??'')==='text_to_isl'?'selected':''; ?>>Speech / Text to ISL</option>
            <option value="isl_to_text" <?php echo ($u['default_comm_mode']??'')==='isl_to_text'?'selected':''; ?>>Camera Sign to Speech</option>
            <option value="split" <?php echo ($u['default_comm_mode']??'')==='split'?'selected':''; ?>>Two-Way Split View</option>
          </select>
        </div>
        <div style="display:flex;align-items:flex-end;padding-bottom:10px">
          <label style="display:inline-flex;align-items:center;gap:8px;font-weight:600;font-size:0.85rem;color:var(--text-muted);cursor:pointer">
            <input type="checkbox" name="auto_tts" value="1" <?php echo !empty($u['auto_tts'])?'checked':''; ?> style="accent-color:var(--teal);width:16px;height:16px"> Auto-speak recognized text
          </label>
        </div>
      </div>
      <button type="submit" class="btn btn-primary" style="align-self:flex-start;margin-top:4px">Save Changes</button>
    </form>
  </div>

  <!-- Display & Feedback -->
  <div style="display:flex;flex-direction:column;gap:20px">
    <div class="card" style="padding:22px">
      <h2 style="margin:0 0 8px;font-size:1rem;font-weight:750">Display &amp; Accessibility</h2>
      <p style="margin:0 0 16px;font-size:0.86rem;color:var(--text-muted);line-height:1.5">Adjust contrast, dyslexia-friendly typography, text size, reading guide, or language instantly across every page.</p>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <button type="button" class="btn btn-sm btn-primary" data-open-a11y><?php echo ic('a11y', 15); ?> Accessibility Settings</button>
        <button type="button" class="btn btn-sm btn-outline" data-toggle-theme><?php echo ic('sun', 15); ?> <span data-theme-label>Light Mode</span></button>
      </div>
    </div>

    <div class="card" style="padding:22px">
      <h2 style="margin:0 0 12px;font-size:1rem;font-weight:750">Send Product Feedback</h2>
      <form id="fbForm" style="display:flex;flex-direction:column;gap:12px">
        <select name="category" class="select">
          <option value="Design & UI">Interface &amp; Usability</option>
          <option value="3D Interpreter">Sign Interpreter</option>
          <option value="Sign Recognition">Camera Recognition</option>
          <option value="Video Calling">Video Calls</option>
          <option value="Learning Modules">Learning Modules</option>
        </select>
        <textarea name="message" class="textarea" rows="3" placeholder="Share suggestions or report an issue…" required></textarea>
        <button type="submit" class="btn btn-sm btn-outline" style="align-self:flex-start">Submit Feedback</button>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('photoInput').onchange = async (e) => {
    const file = e.target.files[0]; if (!file) return;
    const fd = new FormData(); fd.append('photo', file);
    const r = await fetch('api/auth.php?action=upload_photo', { method: 'POST', body: fd });
    const j = await r.json();
    if (j.ok) {
      document.getElementById('profAvatarCircle').innerHTML = '<img src="' + j.avatar_photo + '?t=' + Date.now() + '" alt="">';
      Sambhav.toast('Profile photo updated');
    } else Sambhav.toast(j.error || 'Upload failed');
  };
  document.getElementById('profileForm').onsubmit = async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const data = Object.fromEntries(fd.entries());
    data.auto_tts = e.target.auto_tts.checked ? 1 : 0;
    const r = await fetch('api/auth.php?action=update_profile', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(data) });
    const j = await r.json();
    Sambhav.toast(j.ok ? 'Preferences saved' : (j.error || 'Could not save changes'));
  };
  document.getElementById('fbForm').onsubmit = async (e) => {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(e.target).entries());
    const r = await fetch('api/feedback.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(data) });
    const j = await r.json();
    if (j.ok) { e.target.reset(); Sambhav.toast(j.message || 'Feedback submitted'); }
  };
});
</script>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/app_shell_end.php'; ?>
