<?php
require_once __DIR__ . '/icons.php';
$activeNav = $activeNav ?? 'dashboard';
$pageHeading = $pageHeading ?? 'Workspace';
$u = current_user();
$displayName = $u['full_name'] ?? 'Guest';
$initials = user_initials($displayName);
$navItems = [
    ['key'=>'dashboard',  'label'=>'Overview',     'i18n'=>'nav_dashboard',  'href'=>'dashboard.php',  'icon'=>'home'],
    ['key'=>'translate',  'label'=>'Translate',    'i18n'=>'nav_translate',  'href'=>'translate.php',  'icon'=>'translate'],
    ['key'=>'connect',    'label'=>'Video Call',   'i18n'=>'nav_connect',    'href'=>'connect.php',    'icon'=>'video'],
    ['key'=>'learn',      'label'=>'Learn ISL',    'i18n'=>'nav_learn',      'href'=>'learn.php',      'icon'=>'book'],
    ['key'=>'cultural',   'label'=>'Cultural ISL', 'i18n'=>'nav_cultural',   'href'=>'cultural.php',   'icon'=>'flag'],
    ['key'=>'news',       'label'=>'News',         'i18n'=>'nav_news',       'href'=>'news.php',       'icon'=>'news'],
    ['key'=>'dictionary', 'label'=>'Dictionary',   'i18n'=>'nav_dictionary', 'href'=>'dictionary.php', 'icon'=>'dict'],
];
?>
<div class="app-shell">
  <!-- Hover-Expandable Slim Icon Rail (68px collapsed -> 240px on hover) -->
  <aside class="app-sidebar" id="appSidebar">
    <a href="<?php echo e(app_url('index.php')); ?>" class="sidebar-brand" title="SAMBHAV Home">
      <img class="brand-logo-dark" src="<?php echo e(app_url('assets/landing/clean/sambhav_logo_dark.png')); ?>" alt="SAMBHAV">
      <img class="brand-logo-light" src="<?php echo e(app_url('assets/landing/clean/sambhav_logo_light.png')); ?>" alt="SAMBHAV">
    </a>

    <nav class="sidebar-nav">
      <?php foreach ($navItems as $item): ?>
        <a href="<?php echo e(app_url($item['href'])); ?>" class="side-link <?php echo $activeNav === $item['key'] ? 'active' : ''; ?>" title="<?php echo e($item['label']); ?>">
          <?php echo ic($item['icon'], 18); ?>
          <span class="side-txt" data-i18n="<?php echo e($item['i18n']); ?>"><?php echo e($item['label']); ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <!-- Single Unified Account & Controls Footer -->
    <div class="sidebar-foot">
      <button type="button" class="side-link" data-open-a11y title="Accessibility">
        <?php echo ic('a11y', 18); ?><span class="side-txt">Accessibility</span>
      </button>
      <button type="button" class="side-link" data-toggle-theme title="Switch Theme">
        <?php echo ic('sun', 18); ?><span class="side-txt" data-theme-label>Light Mode</span>
      </button>
      <a href="<?php echo e(app_url($u ? 'profile.php' : 'auth.php')); ?>" class="side-link side-account <?php echo $activeNav === 'profile' ? 'active' : ''; ?>" title="<?php echo e($displayName); ?>">
        <span class="avatar-circle" style="width:26px;height:26px;font-size:0.68rem">
          <?php if (!empty($u['avatar_photo']) && is_file(__DIR__ . '/../' . $u['avatar_photo'])): ?>
            <img src="<?php echo e(app_url($u['avatar_photo'])); ?>" alt="">
          <?php else: ?>
            <?php echo e($initials); ?>
          <?php endif; ?>
        </span>
        <span class="side-txt"><?php echo e($u ? explode(' ', $displayName)[0] : 'Sign In'); ?></span>
      </a>
      <?php if ($u): ?>
        <a href="<?php echo e(app_url('api/auth.php?action=logout&redirect=1')); ?>" data-confirm-logout class="side-link" style="color:var(--coral)" title="Sign Out">
          <?php echo ic('logout', 18); ?><span class="side-txt">Sign Out</span>
        </a>
      <?php endif; ?>
    </div>
  </aside>

  <div class="app-main">
    <header class="app-topbar">
      <div class="app-topbar-left">
        <button type="button" class="btn-icon mobile-menu-btn" data-toggle-sidebar aria-label="Menu"><?php echo ic('menu', 17); ?></button>
        <div class="app-page-title"><?php echo e($pageHeading); ?></div>
      </div>
    </header>
    <main class="app-content">
