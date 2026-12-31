<?php
$pageTitle = $pageTitle ?? 'Sambhav — Indian Sign Language Platform';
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
  <title><?php echo e($pageTitle); ?></title>
  <script>
    (function(){
      try {
        var t = localStorage.getItem('sambhav_theme_v2');
        if (t === 'light') document.documentElement.setAttribute('data-theme','light');
      } catch(e){}
    })();
  </script>
  <link rel="stylesheet" href="<?php echo e(app_url('assets/css/sambhav.css')); ?>?v=5">
</head>
<body>
