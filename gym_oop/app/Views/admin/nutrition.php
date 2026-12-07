<?php
// Variables: $foods, $siteUrl
require __DIR__ . '/../layouts/admin_header.php';
$categories = ['Protein','Carbs','Fats','Fruit','Vegetables','Dairy','Nuts','Supplements','Other'];
?>

<div class="page-header">
  <div>
    <h2>Nutrition Database</h2>
    <p class="text-muted"><?= count($foods) ?> food items available for users to log.</p>
  </div>
  <button class="btn btn-neon" onclick="openModal('add-food-modal')">+ Add Food</button>
</div>

<div style="margin-bottom:1rem;">
  <input type="text" id="food-search" placeholder="Search food…"
    style="max-width:300px;" oninput="filterTable('food-search','food-table')"/>
</div>

<div class="card" style="padding:0; overflow:hidden;">
  <table class="admin-table" id="food-table">
    <thead>
      <tr>
        <th>#</th><th>Name</th><th>Category</th><th>Calories</th>
        <th>Protein</th><th>Carbs</th><th>Fat</th><th>Serving</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($foods as $f): ?>
      <tr>
        <td><?= $f['id'] ?></td>
        <td><strong><?= htmlspecialchars($f['name']) ?></strong></td>
        <td><span class="tag tag-muted"><?= htmlspecialchars($f['category']) ?></span></td>
        <td style="color:var(--neon);font-weight:600;"><?= $f['calories'] ?></td>
        <td style="color:var(--fire);"><?= $f['protein_g'] ?>g</td>
        <td style="opacity:.7;"><?= $f['carbs_g'] ?>g</td>
        <td style="color:var(--ice);"><?= $f['fat_g'] ?>g</td>
        <td class="text-muted"><?= $f['serving_g'] ?>g</td>
        <td>
          <form method="POST" action="<?= $siteUrl ?>/admin/nutrition.php"
            onsubmit="return confirm('Remove this food?')">
            <input type="hidden" name="action" value="delete_food"/>
            <input type="hidden" name="id" value="<?= $f['id'] ?>"/>
            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Add Food Modal -->
<div class="modal-overlay" id="add-food-modal">
  <div class="modal">
    <div class="modal-header">
      <h3>Add Food Item</h3>
      <button class="modal-close" onclick="closeModal('add-food-modal')">✕</button>
    </div>
    <form method="POST" action="<?= $siteUrl ?>/admin/nutrition.php">
      <input type="hidden" name="action" value="add_food"/>
      <div class="form-group">
        <label>Food Name</label>
        <input type="text" name="name" placeholder="e.g. Chicken Breast (grilled)" required/>
      </div>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:.75rem;">
        <div class="form-group">
          <label>Category</label>
          <select name="category">
            <?php foreach ($categories as $c): ?>
            <option value="<?= $c ?>"><?= $c ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Serving size (g)</label>
          <input type="number" name="serving_g" value="100" min="1"/>
        </div>
        <div class="form-group">
          <label>Calories (kcal)</label>
          <input type="number" name="calories" min="0" placeholder="165" required/>
        </div>
        <div class="form-group">
          <label>Protein (g)</label>
          <input type="number" step="0.1" name="protein_g" placeholder="0"/>
        </div>
        <div class="form-group">
          <label>Carbs (g)</label>
          <input type="number" step="0.1" name="carbs_g" placeholder="0"/>
        </div>
        <div class="form-group">
          <label>Fat (g)</label>
          <input type="number" step="0.1" name="fat_g" placeholder="0"/>
        </div>
      </div>
      <button type="submit" class="btn btn-neon btn-full">Add Food</button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
