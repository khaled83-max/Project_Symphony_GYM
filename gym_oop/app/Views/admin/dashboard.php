<?php
// Variables: $totalUsers, $totalActivities, $totalBookings, $totalSchedules,
//            $totalFoods, $recentBookings, $topClasses
require __DIR__ . '/../layouts/admin_header.php';

function fmtT(string $t): string {
  [$h,$m] = explode(':', $t);
  $hr = (int)$h;
  return ($hr%12 ?: 12).':'.$m.' '.($hr>=12?'PM':'AM');
}
?>

<div class="page-header">
  <div>
    <h2>Dashboard</h2>
    <p class="text-muted">Overview of your gym operations.</p>
  </div>
</div>

<!-- Stat cards -->
<div class="stat-grid">
  <div class="card stat-card">
    <div class="stat-label">Members</div>
    <div class="stat-value" data-val="<?= $totalUsers ?>"><?= $totalUsers ?></div>
    <div class="stat-sub">registered users</div>
  </div>
  <div class="card stat-card">
    <div class="stat-label">Activities</div>
    <div class="stat-value" data-val="<?= $totalActivities ?>" style="color:var(--fire)"><?= $totalActivities ?></div>
    <div class="stat-sub">classes offered</div>
  </div>
  <div class="card stat-card">
    <div class="stat-label">Active Bookings</div>
    <div class="stat-value" data-val="<?= $totalBookings ?>" style="color:var(--ice)"><?= $totalBookings ?></div>
    <div class="stat-sub">confirmed sessions</div>
  </div>
  <div class="card stat-card">
    <div class="stat-label">Schedule Slots</div>
    <div class="stat-value" data-val="<?= $totalSchedules ?>"><?= $totalSchedules ?></div>
    <div class="stat-sub">weekly slots</div>
  </div>
  <div class="card stat-card">
    <div class="stat-label">Food Items</div>
    <div class="stat-value" data-val="<?= $totalFoods ?>" style="color:var(--neon)"><?= $totalFoods ?></div>
    <div class="stat-sub">in nutrition database</div>
  </div>
</div>

<div style="display:grid; grid-template-columns:1.5fr 1fr; gap:1.5rem; margin-top:1rem;" class="dash-cols">

  <!-- Recent bookings -->
  <div class="card" style="padding:0; overflow:hidden;">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;">
      <h4>Recent Bookings</h4>
      <a href="<?= $siteUrl ?>/admin/bookings.php" class="btn btn-ghost btn-sm">View all</a>
    </div>
    <table class="admin-table">
      <thead><tr><th>Member</th><th>Class</th><th>Day</th><th>Time</th></tr></thead>
      <tbody>
        <?php foreach ($recentBookings as $b): ?>
        <tr>
          <td><strong><?= htmlspecialchars($b['user_name']) ?></strong></td>
          <td><?= htmlspecialchars($b['title']) ?></td>
          <td><?= $b['day_of_week'] ?></td>
          <td><?= fmtT($b['start_time']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($recentBookings)): ?>
        <tr><td colspan="4" class="text-muted" style="text-align:center;padding:1.5rem;">No bookings yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Top classes -->
  <div class="card">
    <h4 style="margin-bottom:1rem;">Most Booked Classes</h4>
    <?php if (empty($topClasses)): ?>
      <p class="text-muted">No data yet.</p>
    <?php else:
      $maxTotal  = max(array_column($topClasses, 'total'));
      $catColors = ['Cardio'=>'neon','Strength'=>'fire','Yoga'=>'ice','Pilates'=>'ice','Combat'=>'fire'];
      foreach ($topClasses as $cl):
        $pct   = $maxTotal > 0 ? ($cl['total'] / $maxTotal) * 100 : 0;
        $color = $catColors[$cl['category']] ?? 'neon';
    ?>
      <div style="margin-bottom:.85rem;">
        <div style="display:flex;justify-content:space-between;margin-bottom:.25rem;">
          <span style="font-size:.85rem;color:var(--text);"><?= htmlspecialchars($cl['title']) ?></span>
          <span style="font-size:.8rem;color:var(--muted);"><?= $cl['total'] ?> bookings</span>
        </div>
        <div class="macro-bar-wrap">
          <div class="macro-bar" style="width:<?= round($pct) ?>%;background:var(--<?= $color ?>);"></div>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>

</div>

<style>@media(max-width:800px){.dash-cols{grid-template-columns:1fr !important;}}</style>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
