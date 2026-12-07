<?php
require_once __DIR__ . '/../app/Core/bootstrap.php';

use App\Core\Session;
use App\Models\ActivityModel;

Session::start();

$loggedIn   = Session::isLoggedIn();
$user       = Session::currentUser();
$flash      = Session::getFlash();
$siteUrl    = SITE_URL;
$pageTitle  = 'Home';
$activePage = 'home';

$activities = (new ActivityModel())->getAll();
$featured   = array_slice(
    array_filter($activities, fn($a) => $a['calories_burn'] >= 400),
    0, 3
);
if (count($featured) < 3) {
    $featured = array_slice($activities, 0, 3);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>GymPulse — Train Hard. Live Bold.</title>
  <link rel="stylesheet" href="<?= $siteUrl ?>/css/style.css"/>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
</head>
<body>

<nav class="navbar">
  <div class="navbar-inner">
    <a href="<?= $siteUrl ?>/index.php" class="nav-logo">Gym<span>Pulse</span></a>
    <div class="nav-links">
      <a href="<?= $siteUrl ?>/activities.php">Activities</a>
      <a href="<?= $siteUrl ?>/schedule.php">Schedule</a>
      <?php if ($loggedIn): ?>
        <a href="<?= $siteUrl ?>/tracker.php">Calories</a>
        <a href="<?= $siteUrl ?>/bookings.php">My Bookings</a>
        <a href="<?= $siteUrl ?>/logout.php" class="btn btn-ghost btn-sm">Logout</a>
      <?php else: ?>
        <a href="<?= $siteUrl ?>/login.php" class="btn btn-neon btn-sm">Login</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- Hero -->
<section class="hero">
  <div class="container">
    <div class="hero-subtitle">Welcome to GymPulse</div>
    <h1>Train Hard.<br/><span>Live Bold.</span></h1>
    <p>World-class classes, real-time booking, and full calorie tracking — all in one place.</p>
    <div style="display:flex; gap:1rem; flex-wrap:wrap;">
      <?php if ($loggedIn): ?>
        <a href="<?= $siteUrl ?>/dashboard.php" class="btn btn-neon">Go to Dashboard →</a>
      <?php else: ?>
        <a href="<?= $siteUrl ?>/register.php" class="btn btn-neon">Join Free →</a>
        <a href="<?= $siteUrl ?>/login.php"    class="btn btn-ghost">Login</a>
      <?php endif; ?>
      <a href="<?= $siteUrl ?>/activities.php" class="btn btn-ghost">Browse Classes</a>
    </div>
  </div>
</section>

<!-- Features strip -->
<section style="background:var(--dark2);border-top:1px solid var(--border);border-bottom:1px solid var(--border);padding:2.5rem 1.5rem;">
  <div class="container">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:2rem;text-align:center;">
      <div><div style="font-size:2rem;margin-bottom:.5rem;">⚡</div><h4 style="color:var(--neon);">6 Class Types</h4><p>Cardio, Strength, Yoga, Pilates, Combat &amp; more.</p></div>
      <div><div style="font-size:2rem;margin-bottom:.5rem;">📅</div><h4 style="color:var(--fire);">Live Booking</h4><p>Book any session in seconds. Cancel anytime.</p></div>
      <div><div style="font-size:2rem;margin-bottom:.5rem;">🔥</div><h4 style="color:var(--ice);">Calorie Tracker</h4><p>Log meals, track macros, hit your goals every day.</p></div>
      <div><div style="font-size:2rem;margin-bottom:.5rem;">🏆</div><h4 style="color:var(--neon);">Expert Trainers</h4><p>Led by certified coaches with real results.</p></div>
    </div>
  </div>
</section>

<!-- Featured classes -->
<section style="padding:4rem 1.5rem;">
  <div class="container">
    <div class="text-center mb-3">
      <div class="hero-subtitle">Burn more</div>
      <h2>Featured <span style="color:var(--neon)">Classes</span></h2>
    </div>
    <div class="activity-grid">
      <?php foreach ($featured as $a): ?>
      <div class="card activity-card">
        <div class="card-cat"><?= htmlspecialchars($a['category']) ?></div>
        <h3><?= htmlspecialchars($a['title']) ?></h3>
        <div class="meta">
          <span>⏱ <?= $a['duration_min'] ?> min</span>
          <span>🔥 <?= $a['calories_burn'] ?> kcal</span>
          <span>👤 <?= htmlspecialchars($a['trainer']) ?></span>
        </div>
        <p><?= htmlspecialchars($a['description']) ?></p>
        <div style="margin-top:1rem;">
          <a href="<?= $siteUrl ?>/activities.php" class="btn btn-neon btn-sm">Book Now →</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center" style="margin-top:2rem;">
      <a href="<?= $siteUrl ?>/activities.php" class="btn btn-ghost">View All Classes →</a>
    </div>
  </div>
</section>

<?php if (!$loggedIn): ?>
<section style="padding:4rem 1.5rem;background:var(--dark2);border-top:1px solid var(--border);text-align:center;">
  <div class="container" style="max-width:600px;">
    <h2>Ready to <span style="color:var(--neon)">Start?</span></h2>
    <p style="margin-bottom:2rem;">Create your free account and start booking classes today.</p>
    <a href="<?= $siteUrl ?>/register.php" class="btn btn-neon" style="font-size:1.1rem;padding:.8rem 2rem;">
      Create Free Account →
    </a>
  </div>
</section>
<?php endif; ?>

<footer>
  <div class="footer-logo">Gym<span style="color:var(--fire)">Pulse</span></div>
  <p>&copy; <?= date('Y') ?> GymPulse. All rights reserved.</p>
</footer>
<script src="<?= $siteUrl ?>/js/app.js"></script>
</body>
</html>
