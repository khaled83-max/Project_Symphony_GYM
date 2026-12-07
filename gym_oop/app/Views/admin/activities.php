<?php
// Variables: $activities, $siteUrl
require __DIR__ . '/../layouts/admin_header.php';
$categories = ['Cardio','Strength','Yoga','Pilates','Combat','Other'];
?>

<div class="page-header">
  <div>
    <h2>Activities</h2>
    <p class="text-muted">Manage all gym classes and workouts.</p>
  </div>
  <button class="btn btn-neon" onclick="openModal('add-modal')">+ Add Activity</button>
</div>

<div style="margin-bottom:1rem;">
  <input type="text" id="search" placeholder="Search activities…"
    style="max-width:300px;" oninput="filterTable('search','act-table')"/>
</div>

<div class="card" style="padding:0; overflow:hidden;">
  <table class="admin-table" id="act-table">
    <thead>
      <tr>
        <th>#</th><th>Title</th><th>Category</th><th>Duration</th>
        <th>Calories</th><th>Spots</th><th>Trainer</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($activities as $a): ?>
      <tr>
        <td><?= $a['id'] ?></td>
        <td>
          <strong><?= htmlspecialchars($a['title']) ?></strong><br/>
          <span class="text-muted" style="font-size:.75rem;">
            <?= htmlspecialchars(substr($a['description'], 0, 55)) ?>…
          </span>
        </td>
        <td>
          <?php $c = match($a['category']){ 'Cardio'=>'neon','Strength'=>'fire',default=>'ice' }; ?>
          <span class="tag tag-<?= $c ?>"><?= htmlspecialchars($a['category']) ?></span>
        </td>
        <td><?= $a['duration_min'] ?> min</td>
        <td><?= $a['calories_burn'] ?> kcal</td>
        <td><?= $a['max_spots'] ?></td>
        <td><?= htmlspecialchars($a['trainer']) ?></td>
        <td>
          <div class="action-group">
            <button class="btn btn-ghost btn-sm" onclick='openEdit(<?= json_encode($a) ?>)'>Edit</button>
            <form method="POST" action="<?= $siteUrl ?>/admin/activities.php"
              style="display:inline;" onsubmit="return confirm('Delete this activity?')">
              <input type="hidden" name="action" value="delete"/>
              <input type="hidden" name="id" value="<?= $a['id'] ?>"/>
              <button type="submit" class="btn btn-danger btn-sm">Delete</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($activities)): ?>
      <tr><td colspan="8" class="text-muted" style="text-align:center;padding:2rem;">No activities yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- Add Modal -->
<div class="modal-overlay" id="add-modal">
  <div class="modal">
    <div class="modal-header">
      <h3>Add Activity</h3>
      <button class="modal-close" onclick="closeModal('add-modal')">✕</button>
    </div>
    <form method="POST" action="<?= $siteUrl ?>/admin/activities.php">
      <input type="hidden" name="action" value="add"/>
      <?php require __DIR__ . '/partials/activity_form.php'; ?>
      <button type="submit" class="btn btn-neon btn-full">Save Activity</button>
    </form>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="edit-modal">
  <div class="modal">
    <div class="modal-header">
      <h3>Edit Activity</h3>
      <button class="modal-close" onclick="closeModal('edit-modal')">✕</button>
    </div>
    <form method="POST" action="<?= $siteUrl ?>/admin/activities.php" id="edit-form">
      <input type="hidden" name="action" value="edit"/>
      <input type="hidden" name="id" id="edit-id"/>
      <?php require __DIR__ . '/partials/activity_form.php'; ?>
      <button type="submit" class="btn btn-fire btn-full">Update Activity</button>
    </form>
  </div>
</div>

<script>
function openEdit(a) {
  const f = document.getElementById('edit-form');
  document.getElementById('edit-id').value = a.id;
  f.title.value         = a.title;
  f.description.value   = a.description;
  f.category.value      = a.category;
  f.duration_min.value  = a.duration_min;
  f.calories_burn.value = a.calories_burn;
  f.max_spots.value     = a.max_spots;
  f.trainer.value       = a.trainer;
  openModal('edit-modal');
}
</script>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
