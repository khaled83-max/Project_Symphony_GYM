<?php
// Variables: $user, $totalBookings, $totalCalToday, $macros, $upcoming, $activityCount, $calorieGoal
require __DIR__ . '/../layouts/header.php';

function fmtT(string $t): string {
    [$h, $m] = explode(':', $t);
    $hr = (int)$h;
    return ($hr % 12 ?: 12) . ':' . $m . ' ' . ($hr >= 12 ? 'PM' : 'AM');
}
?>

<div class="hero" style="padding:3rem 1.5rem;">
  <div class="container">
    <div class="hero-subtitle">Welcome back</div>
    <h1><?= htmlspecialchars($user['name']) ?> 💪</h1>
    <p>Here's your fitness snapshot for today.</p>
    <div style="display:flex; gap:1rem; margin-top:1.5rem; flex-wrap:wrap;">
      <a href="<?= $siteUrl ?>/activities.php" class="btn btn-neon">Browse Classes</a>
      <a href="<?= $siteUrl ?>/tracker.php"    class="btn btn-ghost">Track Calories</a>
    </div>
  </div>
</div>

<div class="container" style="padding-top:2rem; padding-bottom:3rem;">

  <!-- Stat cards -->
  <div class="stat-grid">
    <div class="card stat-card">
      <div class="stat-label">Active Bookings</div>
      <div class="stat-value" data-val="<?= $totalBookings ?>"><?= $totalBookings ?></div>
      <div class="stat-sub">confirmed sessions</div>
    </div>
    <div class="card stat-card">
      <div class="stat-label">Calories Today</div>
      <div class="stat-value" data-val="<?= $totalCalToday ?>" style="color:var(--fire)"><?= $totalCalToday ?></div>
      <div class="stat-sub">of <?= $calorieGoal ?> kcal goal</div>
    </div>
    <div class="card stat-card">
      <div class="stat-label">Available Classes</div>
      <div class="stat-value" data-val="<?= $activityCount ?>" style="color:var(--ice)"><?= $activityCount ?></div>
      <div class="stat-sub">across all categories</div>
    </div>
    <div class="card stat-card">
      <div class="stat-label">Calorie Ring</div>
      <div id="cal-ring"></div>
    </div>
  </div>

  <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; margin-top:1rem;" class="dash-cols">

    <!-- Upcoming sessions -->
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
        <h3>Upcoming Sessions</h3>
        <a href="<?= $siteUrl ?>/bookings.php" class="btn btn-ghost btn-sm">View all</a>
      </div>
      <?php if (empty($upcoming)): ?>
        <p class="text-muted">No upcoming sessions. <a href="<?= $siteUrl ?>/activities.php">Book a class</a></p>
      <?php else: ?>
        <?php foreach ($upcoming as $s): ?>
        <div style="padding:.75rem 0; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center;">
          <div>
            <strong><?= htmlspecialchars($s['title']) ?></strong>
            <div class="text-muted" style="font-size:.8rem;">
              <?= $s['day_of_week'] ?> · <?= fmtT($s['start_time']) ?> · <?= htmlspecialchars($s['room']) ?>
            </div>
          </div>
          <?php $catColor = match($s['category']) { 'Cardio'=>'neon', 'Strength'=>'fire', default=>'ice' }; ?>
          <span class="tag tag-<?= $catColor ?>"><?= htmlspecialchars($s['category']) ?></span>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Macros -->
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
        <h3>Today's Nutrition</h3>
        <a href="<?= $siteUrl ?>/tracker.php" class="btn btn-ghost btn-sm">Full tracker</a>
      </div>
      <?php
        $p  = round($macros['protein'] ?? 0);
        $cr = round($macros['carbs']   ?? 0);
        $f  = round($macros['fat']     ?? 0);
      ?>
      <div style="margin-bottom:1rem;">
        <div style="display:flex; justify-content:space-between; margin-bottom:.3rem;">
          <span style="font-size:.8rem; color:var(--muted)">Protein</span>
          <span style="font-size:.8rem;"><?= $p ?>g / 150g</span>
        </div>
        <div class="macro-bar-wrap"><div class="macro-bar macro-protein" style="width:<?= min(($p/150)*100,100) ?>%"></div></div>
      </div>
      <div style="margin-bottom:1rem;">
        <div style="display:flex; justify-content:space-between; margin-bottom:.3rem;">
          <span style="font-size:.8rem; color:var(--muted)">Carbs</span>
          <span style="font-size:.8rem;"><?= $cr ?>g / 250g</span>
        </div>
        <div class="macro-bar-wrap"><div class="macro-bar macro-carbs" style="width:<?= min(($cr/250)*100,100) ?>%"></div></div>
      </div>
      <div>
        <div style="display:flex; justify-content:space-between; margin-bottom:.3rem;">
          <span style="font-size:.8rem; color:var(--muted)">Fat</span>
          <span style="font-size:.8rem;"><?= $f ?>g / 65g</span>
        </div>
        <div class="macro-bar-wrap"><div class="macro-bar macro-fat" style="width:<?= min(($f/65)*100,100) ?>%"></div></div>
      </div>
    </div>

  </div>
</div>

<style>@media(max-width:700px){.dash-cols{grid-template-columns:1fr !important;}}</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
  drawCalorieRing(<?= $totalCalToday ?>, <?= $calorieGoal ?>, 'cal-ring');
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
