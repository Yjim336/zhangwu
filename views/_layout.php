<?php
// Unified layout with mobile-first improvements and safe nav
?><!doctype html>
<html lang="zh-CN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
  <title><?= isset($page_title)? h($page_title) : '对账系统' ?></title>
  <link rel="stylesheet" href="/assets/style.css">
  <link rel="stylesheet" href="/assets/mobile_ui_patch.css">
  <style>
    html,body{ font-size:16px; }
    header{ position:sticky; top:0; z-index:20; background:#0b1220; border-bottom:1px solid #1f2937; }
    header .bar{ display:flex; align-items:center; justify-content:space-between; padding:10px 12px; }
    .brand{ font-weight:700; font-size:18px; }
    nav a{ margin-right:10px }
    .container{ max-width:1100px; margin:0 auto; padding:12px }
    .card{ background:#0f172a; border:1px solid #1f2937; border-radius:12px; padding:12px; margin:10px 0 }
    .grid{ display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px }
    .table-wrap{ overflow-x:auto; -webkit-overflow-scrolling:touch }
    table{ width:100%; border-collapse:collapse; }
    th,td{ padding:10px 8px; border-bottom:1px dashed #253045; }
    th{ text-align:left; font-weight:600 }
    .btn{ display:inline-block; padding:10px 14px; border-radius:10px; border:1px solid #374151; text-decoration:none; }
    .btn-primary{ background:#2563eb; color:#fff; border-color:#2563eb }
    .btn-danger{ background:#dc2626; color:#fff; border-color:#dc2626 }
    .input, select.input{ width:100%; padding:9px 10px; border-radius:8px; border:1px solid #334155; background:#0b1220; color:#e5e7eb }
    .small{ opacity:.85; font-size:.92rem }
    .badge{ background:#1f2937; color:#E5E7EB; border:1px solid #374151; padding:2px 6px; border-radius:8px }
    .flash{ background:#1f2937; border:1px solid #374151; padding:8px 10px; border-radius:10px; margin-bottom:10px }
    /* Bottom nav for mobile */
    .bottom-nav{ position:fixed; bottom:0; left:0; right:0; background:#0b1220; border-top:1px solid #1f2937; display:flex; z-index:30 }
    .bottom-nav a{ flex:1; text-align:center; padding:10px 0; text-decoration:none; border-right:1px solid #132035 }
    .bottom-nav a:last-child{ border-right:none }
    .spacer{ height:56px } /* prevent overlap with bottom nav */
    @media(min-width: 820px){ .grid{ grid-template-columns:repeat(3,minmax(0,1fr)); } .bottom-nav,.spacer{ display:none } }
  </style>
</head>
<body>
  <header>
    <div class="bar">
      <div class="brand">对账系统</div>
      <nav>
        <a class="btn" href="./index.php?a=ar">应收</a>
        <a class="btn" href="./index.php?a=rcpts">实收</a>
        <a class="btn" href="./index.php?a=diagnostics">诊断</a>
        <a class="btn" href="./index.php?a=tools">工具</a>
        <?php if(function_exists('role') && role()==='admin'): ?>
          <a class="btn" href="./index.php?a=users">用户</a>
          <a class="btn" href="./index.php?a=logs">日志</a>
          <a class="btn" href="./index.php?a=admin_wipe">清库</a>
        <?php endif; ?>
        <?php if(function_exists('current_user') && current_user()): ?>
          <a class="btn" href="./index.php?a=profile">密码</a>
          <a class="btn" href="./index.php?a=logout">退出</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>
  <div class="container">
    <?php if(function_exists('get_flash') && ($__f=get_flash())): ?>
      <div class="flash"><?= h($__f) ?></div>
    <?php endif; ?>
    <?= $content ?? '' ?>
    <div class="spacer"></div>
  </div>
  <!-- Bottom nav (mobile only) -->
  <div class="bottom-nav">
    <a href="./index.php?a=ar">应收</a>
    <a href="./index.php?a=rcpts">实收</a>
    <a href="./index.php?a=diagnostics">诊断</a>
    <a href="./index.php?a=tools">工具</a>
  </div>
</body>
</html>
