<?php
// includes/header.php
$user = currentUser($pdo);
$theme = $user['theme'] ?? 'light';
$flash = getFlash();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= $theme ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= $pageTitle ?? 'EcoTrack' ?> | EcoTrack</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body class="theme-<?= $theme ?>">

<?php if($flash): ?>
<div class="flash flash-<?= $flash['type'] ?>" id="globalFlash">
  <i class="fa <?= $flash['type']==='success'?'fa-check-circle':'fa-exclamation-circle' ?>"></i>
  <?= sanitize($flash['msg']) ?>
  <button onclick="this.parentElement.remove()">×</button>
</div>
<?php endif; ?>

<nav class="navbar" id="navbar">
  <div class="nav-container">
    <a href="<?= BASE_URL ?>/dashboard.php" class="nav-brand">
      <span class="brand-icon">🌿</span>
      <span class="brand-text">Eco<span class="accent">Track</span></span>
    </a>

    <div class="nav-links" id="navLinks">
      <a href="<?= BASE_URL ?>/dashboard.php"    class="nav-link <?= $currentPage==='dashboard'?'active':'' ?>">
        <i class="fa fa-gauge"></i> Dashboard
      </a>
      <a href="<?= BASE_URL ?>/waste-log.php"    class="nav-link <?= $currentPage==='waste-log'?'active':'' ?>">
        <i class="fa fa-recycle"></i> Waste Log
      </a>
      <a href="<?= BASE_URL ?>/recycling.php"    class="nav-link <?= $currentPage==='recycling'?'active':'' ?>">
        <i class="fa fa-leaf"></i> Recycling
      </a>
      <a href="<?= BASE_URL ?>/pickup.php"       class="nav-link <?= $currentPage==='pickup'?'active':'' ?>">
        <i class="fa fa-truck"></i> Pickups
      </a>
      <a href="<?= BASE_URL ?>/analytics.php"    class="nav-link <?= $currentPage==='analytics'?'active':'' ?>">
        <i class="fa fa-chart-line"></i> Analytics
      </a>
      <?php if($user['role']==='admin'): ?>
      <div class="nav-dropdown-wrap">
        <a href="<?= BASE_URL ?>/admin/index.php" class="nav-link nav-admin <?= strpos($_SERVER['PHP_SELF'],'admin')!==false?'active':'' ?>">
          <i class="fa fa-shield-halved"></i> Admin <i class="fa fa-chevron-down" style="font-size:.65rem;margin-left:2px;"></i>
        </a>
        <div class="nav-sub-dropdown">
          <a href="<?= BASE_URL ?>/admin/index.php"><i class="fa fa-gauge"></i> Overview</a>
          <a href="<?= BASE_URL ?>/admin/categories.php"><i class="fa fa-tags"></i> Categories</a>
          <a href="<?= BASE_URL ?>/admin/zones.php"><i class="fa fa-map"></i> Zones</a>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <div class="nav-actions">
      <button class="theme-toggle" id="themeToggle" title="Toggle theme">
        <i class="fa <?= $theme==='dark'?'fa-sun':'fa-moon' ?>"></i>
      </button>
      <div class="nav-avatar-wrap" id="avatarMenu">
        <div class="nav-avatar">
          <?php if($user['avatar']): ?>
            <img src="<?= BASE_URL.'/uploads/avatars/'.htmlspecialchars($user['avatar']) ?>" alt="avatar">
          <?php else: ?>
            <span><?= strtoupper(substr($user['name'],0,1)) ?></span>
          <?php endif; ?>
        </div>
        <div class="avatar-dropdown">
          <div class="dropdown-header">
            <strong><?= sanitize($user['name']) ?></strong>
            <small><?= sanitize($user['email']) ?></small>
          </div>
          <a href="<?= BASE_URL ?>/profile.php"><i class="fa fa-user"></i> My Profile</a>
          <a href="<?= BASE_URL ?>/settings.php"><i class="fa fa-gear"></i> Settings</a>
          <div class="dropdown-divider"></div>
          <a href="<?= BASE_URL ?>/api/logout.php" class="logout-link"><i class="fa fa-right-from-bracket"></i> Log Out</a>
        </div>
      </div>
      <button class="hamburger" id="hamburger">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</nav>

<main class="main-content">
