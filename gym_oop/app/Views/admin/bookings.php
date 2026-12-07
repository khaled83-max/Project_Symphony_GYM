<?php
// Variables: $bookings, $siteUrl
require __DIR__ . '/../layouts/admin_header.php';

function fmtT(string $t): string {
  [$h,$m] = explode(':', $t);
  $hr = (int)$h;
  return ($hr%12 ?: 12).':'.$m.' '.($hr>=12?'PM':'AM');
}
?>

<div class="page-header">
  <div>
    <h2>All Bookings</h2>
    <p class="text-muted">Showing last 200 bookings.</p>
  </div>
  <div style="display:flex; gap:.5rem;">
    <button class="btn btn-ghost btn-sm" id="f-all"       onclick="filterStatus('all')">All</button>
    <button class="btn btn-neon btn-sm"  id="f-confirmed" onclick="filterStatus('confirmed')">Confirmed</button>
    <button class="btn btn-ghost btn-sm" id="f-cancelled" onclick="filterStatus('cancelled')">Cancelled</button>
  </div>
</div>

<div style="margin-bottom:1rem;">
  <input type="text" id="bk-search" placeholder="Search member or class…"
    style="max-width:300px;" oninput="filterTable('bk-search','bk-table')"/>
</div>

<div class="card" style="padding:0; overflow:hidden;">
  <table class="admin-table" id="bk-table">
    <thead>
      <tr><th>#</th><th>Member</th><th>Class</th><th>Day / Time</th><th>Room</th><th>Status</th><th>Booked At</th></tr>
    </thead>
    <tbody id="bk-body">
      <?php foreach ($bookings as $b):
        $c = match($b['category']){ 'Cardio'=>'neon','Strength'=>'fire',default=>'ice' };
      ?>
      <tr data-status="<?= $b['status'] ?>">
        <td><?= $b['id'] ?></td>
        <td>
          <strong><?= htmlspecialchars($b['user_name']) ?></strong><br/>
          <span class="text-muted" style="font-size:.75rem;"><?= htmlspecialchars($b['user_email']) ?></span>
        </td>
        <td>
          <?= htmlspecialchars($b['title']) ?>
          <span class="tag tag-<?= $c ?>"><?= $b['category'] ?></span>
        </td>
        <td>
          <?= $b['day_of_week'] ?><br/>
          <span class="text-muted" style="font-size:.75rem;">
            <?= fmtT($b['start_time']) ?> – <?= fmtT($b['end_time']) ?>
          </span>
        </td>
        <td><?= htmlspecialchars($b['room']) ?></td>
        <td>
          <span class="tag tag-<?= $b['status']==='confirmed'?'neon':'muted' ?>">
            <?= $b['status'] ?>
          </span>
        </td>
        <td class="text-muted" style="font-size:.75rem;">
          <?= date('M d, Y H:i', strtotime($b['booked_at'])) ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($bookings)): ?>
      <tr><td colspan="7" class="text-muted" style="text-align:center;padding:2rem;">No bookings found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
function filterStatus(status) {
  ['all','confirmed','cancelled'].forEach(s => {
    const btn = document.getElementById('f-' + s);
    btn.className = 'btn btn-sm ' + (s === status ? 'btn-neon' : 'btn-ghost');
  });
  document.querySelectorAll('#bk-body tr').forEach(row => {
    row.style.display = (status === 'all' || row.dataset.status === status) ? '' : 'none';
  });
}
</script>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
