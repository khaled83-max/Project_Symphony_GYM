<?php
// app/Views/layouts/header.php
// Variables: $pageTitle, $activePage, $loggedIn, $flash, $siteUrl
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= htmlspecialchars($pageTitle ?? 'GymPulse') ?> — GymPulse</title>
  <link rel="stylesheet" href="<?= $siteUrl ?>/css/style.css"/>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
</head>
<body>

<nav class="navbar">
  <div class="navbar-inner">
    <a href="<?= $siteUrl ?>/index.php" class="nav-logo">Gym<span>Pulse</span></a>
    <div class="nav-links">
      <a href="<?= $siteUrl ?>/activities.php"  <?= ($activePage??'')==='activities' ? 'class="active"':'' ?>>Activities</a>
      <a href="<?= $siteUrl ?>/schedule.php"    <?= ($activePage??'')==='schedule'   ? 'class="active"':'' ?>>Schedule</a>
      <?php if ($loggedIn ?? false): ?>
        <a href="<?= $siteUrl ?>/tracker.php"   <?= ($activePage??'')==='tracker'    ? 'class="active"':'' ?>>Calories</a>
        <a href="<?= $siteUrl ?>/bookings.php"  <?= ($activePage??'')==='bookings'   ? 'class="active"':'' ?>>My Bookings</a>
        <a href="<?= $siteUrl ?>/logout.php" class="btn btn-neon btn-sm">Logout</a>
      <?php else: ?>
        <a href="<?= $siteUrl ?>/login.php" class="btn btn-neon btn-sm">Login</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<?php if (!empty($flash)): ?>
<div class="container mt-2">
  <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
    <?= htmlspecialchars($flash['msg']) ?>
  </div>
</div>
<?php endif; ?>
