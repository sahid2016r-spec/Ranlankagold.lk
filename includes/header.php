<!DOCTYPE html>
<html lang="en-LK">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php 
    if (function_exists('rl_current_page_social_meta')) {
      $rlMeta = rl_current_page_social_meta();
      echo '<title>' . rl_h((string) $rlMeta['title']) . '</title>' . "\n";
    } else {
      echo '<title>Ran Lanka | Trusted Gold Buying & Selling</title>' . "\n";
    }
  ?>
  <?php include __DIR__ . '/pwa-head.php'; ?>

  <link href="assets/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">

  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/style.css'); ?>">
  <link rel="stylesheet" href="assets/css/blogs.css?v=20260430-1">
  <link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/responsive.css'); ?>">
  <?php
  // --- Website theme injection ---
  if (function_exists('rl_setting')) {
    $rlWebTheme = rl_setting('website_theme', 'default');
    $rlWebThemes = [
      'default'    => ['p'=>'#7a0649','pd'=>'#5a0336','a'=>'#f2c94c','al'=>'#fff4cc','tc'=>'#1f2937','hc'=>'#111827'],
      'royal_blue' => ['p'=>'#1a3a8a','pd'=>'#0e2461','a'=>'#f2c94c','al'=>'#fff4cc','tc'=>'#1f2937','hc'=>'#0e2461'],
      'emerald'    => ['p'=>'#065f46','pd'=>'#034732','a'=>'#f59e0b','al'=>'#fef3c7','tc'=>'#1f2937','hc'=>'#034732'],
      'crimson'    => ['p'=>'#b91c1c','pd'=>'#991b1b','a'=>'#94a3b8','al'=>'#f1f5f9','tc'=>'#1f2937','hc'=>'#7f1d1d'],
      'purple'     => ['p'=>'#5b21b6','pd'=>'#3b0764','a'=>'#f2c94c','al'=>'#fff4cc','tc'=>'#1f2937','hc'=>'#3b0764'],
      'midnight'   => ['p'=>'#1e293b','pd'=>'#0f172a','a'=>'#f2c94c','al'=>'#fff4cc','tc'=>'#e5e7eb','hc'=>'#f3f4f6'],
    ];
    if (!isset($rlWebThemes[$rlWebTheme])) { $rlWebTheme = 'default'; }
    if ($rlWebTheme !== 'default') {
      $wt = $rlWebThemes[$rlWebTheme];
      echo '<style>:root{';
      echo '--primary:' . $wt['p'] . ';';
      echo '--primary-dark:' . $wt['pd'] . ';';
      echo '--accent:' . $wt['a'] . ';';
      echo '--accent-light:' . $wt['al'] . ';';
      echo '--text-color:' . $wt['tc'] . ';';
      echo '--heading-color:' . $wt['hc'] . ';';
      echo '--gold-glow:0 8px 25px ' . $wt['a'] . '55;';
      echo '}</style>';
    }
  }
  ?>
</head>
<body>
