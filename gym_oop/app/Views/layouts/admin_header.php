<?php // app/Views/layouts/admin_header.php ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin: <?= htmlspecialchars($pageTitle ?? '') ?> — GymPulse</title>
  <link rel="stylesheet" href="<?= $siteUrl ?>/css/style.css"/>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
</head>
<body>

<nav class="navbar">
  <div class="navbar-inner">
    <a href="<?= $siteUrl ?>/admin/dashboard.php" class="nav-logo" style="font-size:1.4rem;">
      Gym<span>Pulse</span>
      <span style="color:var(--muted); font-size:.8rem; margin-left:.5rem;">ADMIN</span>
    </a>
    <div class="nav-links">
      <span style="color:var(--muted); font-size:.85rem;">👤 <?= htmlspecialchars($user['name'] ?? '') ?></span>
      <a href="<?= $siteUrl ?>/index.php" class="btn btn-neon btn-sm">View Site</a>
      <a href="<?= $siteUrl ?>/logout.php" class="btn btn-fire btn-sm">Logout</a>
    </div>
  </div>
</nav>

<?php if (!empty($flash)): ?>
<div class="container mt-1">
  <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
    <?= htmlspecialchars($flash['msg']) ?>
  </div>
</div>
<?php endif; ?>

<div class="layout">
<aside class="sidebar">
  <div class="sidebar-section">Main</div>
  <a href="<?= $siteUrl ?>/admin/dashboard.php"  class="<?= ($activePage??'')==='dashboard'  ? 'active':'' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
    Dashboard
  </a>
  <div class="sidebar-section">Content</div>
  <a href="<?= $siteUrl ?>/admin/activities.php" class="<?= ($activePage??'')==='activities' ? 'active':'' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
    Activities
  </a>
  <a href="<?= $siteUrl ?>/admin/schedules.php"  class="<?= ($activePage??'')==='schedules'  ? 'active':'' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
    Schedules
  </a>
  <a href="<?= $siteUrl ?>/admin/nutrition.php"  class="<?= ($activePage??'')==='nutrition'  ? 'active':'' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
    Nutrition DB
  </a>
  <div class="sidebar-section">People</div>
  <a href="<?= $siteUrl ?>/admin/users.php"      class="<?= ($activePage??'')==='users'      ? 'active':'' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
    Users
  </a>
  <a href="<?= $siteUrl ?>/admin/bookings.php"   class="<?= ($activePage??'')==='bookings'   ? 'active':'' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>
    Bookings
  </a>
</aside>
<main class="main-content">
