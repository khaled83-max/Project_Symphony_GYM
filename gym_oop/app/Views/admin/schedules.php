<?php
// Variables: $schedules, $activities, $siteUrl
require __DIR__ . '/../layouts/admin_header.php';
$days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];

function fmtT(string $t): string {
  [$h,$m] = explode(':', $t);
  $hr = (int)$h;
  return ($hr%12 ?: 12).':'.$m.' '.($hr>=12?'PM':'AM');
}
?>

<div class="page-header">
  <div>
    <h2>Schedules</h2>
    <p class="text-muted">Assign activities to weekly time slots.</p>
  </div>
  <button class="btn btn-neon" onclick="openModal('add-schedule-modal')">+ Add Slot</button>
</div>

<div class="card" style="padding:0; overflow:hidden;">
  <table class="admin-table">
    <thead>
      <tr><th>Day</th><th>Activity</th><th>Category</th><th>Start</th><th>End</th><th>Room</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php foreach ($schedules as $s):
        $c = match($s['category']){ 'Cardio'=>'neon','Strength'=>'fire',default=>'ice' };
      ?>
      <tr>
        <td><strong><?= $s['day_of_week'] ?></strong></td>
        <td><?= htmlspecialchars($s['title']) ?></td>
        <td><span class="tag tag-<?= $c ?>"><?= $s['category'] ?></span></td>
        <td><?= fmtT($s['start_time']) ?></td>
        <td><?= fmtT($s['end_time']) ?></td>
        <td><?= htmlspecialchars($s['room']) ?></td>
        <td>
          <form method="POST" action="<?= $siteUrl ?>/admin/schedules.php"
            onsubmit="return confirm('Remove this slot?')">
            <input type="hidden" name="action" value="delete"/>
            <input type="hidden" name="id" value="<?= $s['id'] ?>"/>
            <button type="submit" class="btn btn-danger btn-sm">Remove</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($schedules)): ?>
      <tr><td colspan="7" class="text-muted" style="text-align:center;padding:2rem;">No schedule slots yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- Add Schedule Modal -->
<div class="modal-overlay" id="add-schedule-modal">
  <div class="modal">
    <div class="modal-header">
      <h3>Add Schedule Slot</h3>
      <button class="modal-close" onclick="closeModal('add-schedule-modal')">✕</button>
    </div>
    <form method="POST" action="<?= $siteUrl ?>/admin/schedules.php">
      <input type="hidden" name="action" value="add"/>
      <div class="form-group">
        <label>Activity</label>
        <select name="activity_id" required>
          <option value="">— Select activity —</option>
          <?php foreach ($activities as $a): ?>
          <option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:.75rem;">
        <div class="form-group">
          <label>Day</label>
          <select name="day_of_week" required>
            <?php foreach ($days as $d): ?>
            <option value="<?= $d ?>"><?= $d ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Room</label>
          <input type="text" name="room" placeholder="e.g. Studio A" value="Main Floor"/>
        </div>
        <div class="form-group">
          <label>Start Time</label>
          <input type="time" name="start_time" required/>
        </div>
        <div class="form-group">
          <label>End Time</label>
          <input type="time" name="end_time" required/>
        </div>
      </div>
      <button type="submit" class="btn btn-neon btn-full">Add Slot</button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
