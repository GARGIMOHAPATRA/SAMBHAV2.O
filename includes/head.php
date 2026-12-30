<?php
$pageTitle = $pageTitle ?? 'Sambhav — Indian Sign Language Platform';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo e($pageTitle); ?></title>
  <script>
    (function(){
      try {
        var t = localStorage.getItem('sambhav_theme_v2');
        if (t === 'light') document.documentElement.setAttribute('data-theme','light');
      } catch(e){}
    })();
  </script>
  <link rel="stylesheet" href="<?php echo e(app_url('assets/css/sambhav.css')); ?>?v=4">
</head>
<body>
