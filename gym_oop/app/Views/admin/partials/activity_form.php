<?php
// Shared form fields used in both add and edit modals
$categories = ['Cardio','Strength','Yoga','Pilates','Combat','Other'];
?>
<div class="form-group">
  <label>Title</label>
  <input type="text" name="title" placeholder="e.g. Power Cycling" required/>
</div>
<div class="form-group">
  <label>Description</label>
  <textarea name="description" placeholder="Short class description…"></textarea>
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
    <label>Trainer</label>
    <input type="text" name="trainer" placeholder="Coach name"/>
  </div>
  <div class="form-group">
    <label>Duration (min)</label>
    <input type="number" name="duration_min" value="60" min="10" max="180"/>
  </div>
  <div class="form-group">
    <label>Calories Burned</label>
    <input type="number" name="calories_burn" value="300" min="0"/>
  </div>
  <div class="form-group">
    <label>Max Spots</label>
    <input type="number" name="max_spots" value="20" min="1" max="100"/>
  </div>
</div>
