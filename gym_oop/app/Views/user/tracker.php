<?php
// Variables: $siteUrl
require __DIR__ . '/../layouts/header.php';
?>

<div class="hero" style="padding:3rem 1.5rem;">
  <div class="container">
    <div class="hero-subtitle">Fuel your performance</div>
    <h1>Calorie <span>Tracker</span></h1>
    <p>Log your meals, track your macros, crush your goals.</p>
  </div>
</div>

<div class="container" style="padding:2rem 1.5rem 4rem;">

  <div style="display:flex; gap:1rem; align-items:center; margin-bottom:2rem; flex-wrap:wrap;">
    <div style="display:flex; align-items:center; gap:.5rem;">
      <label style="color:var(--muted);font-size:.8rem;text-transform:uppercase;letter-spacing:.08em;">Date</label>
      <input type="date" id="log-date" value="<?= date('Y-m-d') ?>" style="width:160px;"/>
    </div>
    <button class="btn btn-neon btn-sm" onclick="openModal('add-food-modal')">+ Log Food</button>
  </div>

  <div style="display:grid; grid-template-columns:1fr 1.6fr; gap:1.5rem;" class="tracker-cols">

    <!-- Ring + macros -->
    <div>
      <div class="card" style="margin-bottom:1rem;">
        <h4 style="margin-bottom:1rem;">Daily Summary</h4>
        <div class="calorie-ring-wrap"><div id="cal-ring"></div></div>
        <div style="margin-top:1.25rem; display:flex; flex-direction:column; gap:.75rem;">
          <div>
            <div style="display:flex;justify-content:space-between;margin-bottom:.25rem;">
              <span style="font-size:.8rem;color:var(--fire);font-weight:600;">Protein</span>
              <span id="prot-lbl" class="text-muted" style="font-size:.8rem;">0g / 150g</span>
            </div>
            <div class="macro-bar-wrap"><div class="macro-bar macro-protein" id="prot-bar" style="width:0%"></div></div>
          </div>
          <div>
            <div style="display:flex;justify-content:space-between;margin-bottom:.25rem;">
              <span style="font-size:.8rem;color:var(--neon);font-weight:600;">Carbs</span>
              <span id="carb-lbl" class="text-muted" style="font-size:.8rem;">0g / 250g</span>
            </div>
            <div class="macro-bar-wrap"><div class="macro-bar macro-carbs" id="carb-bar" style="width:0%"></div></div>
          </div>
          <div>
            <div style="display:flex;justify-content:space-between;margin-bottom:.25rem;">
              <span style="font-size:.8rem;color:var(--ice);font-weight:600;">Fat</span>
              <span id="fat-lbl" class="text-muted" style="font-size:.8rem;">0g / 65g</span>
            </div>
            <div class="macro-bar-wrap"><div class="macro-bar macro-fat" id="fat-bar" style="width:0%"></div></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Food log -->
    <div class="card" style="padding:0; overflow:hidden;">
      <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
        <h4>Food Log</h4>
        <span id="entry-count" class="text-muted" style="font-size:.8rem;">0 entries</span>
      </div>
      <div id="food-log" style="min-height:200px;">
        <p class="text-muted" style="padding:2rem;text-align:center;">Loading…</p>
      </div>
    </div>

  </div>
</div>

<!-- Add Food Modal -->
<div class="modal-overlay" id="add-food-modal">
  <div class="modal">
    <div class="modal-header">
      <h3>Log Food</h3>
      <button class="modal-close" onclick="closeModal('add-food-modal')">✕</button>
    </div>

    <div class="form-group">
      <label>Search food database</label>
      <input type="text" id="food-search" placeholder="Type food name…"/>
      <div id="food-suggestions" style="background:var(--dark3);border-radius:var(--radius-sm);margin-top:.25rem;max-height:180px;overflow-y:auto;"></div>
    </div>

    <form id="log-form">
      <div class="form-group">
        <label>Food Name</label>
        <input type="text" id="f-name" name="food_name" placeholder="e.g. Chicken Breast" required/>
      </div>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:.75rem;">
        <div class="form-group">
          <label>Calories (kcal)</label>
          <input type="number" id="f-cal" name="calories" min="1" placeholder="200" required/>
        </div>
        <div class="form-group">
          <label>Meal type</label>
          <select name="meal_type" id="f-meal">
            <option value="breakfast">Breakfast</option>
            <option value="lunch">Lunch</option>
            <option value="dinner">Dinner</option>
            <option value="snack" selected>Snack</option>
          </select>
        </div>
        <div class="form-group">
          <label>Protein (g)</label>
          <input type="number" step="0.1" id="f-prot" name="protein_g" placeholder="0"/>
        </div>
        <div class="form-group">
          <label>Carbs (g)</label>
          <input type="number" step="0.1" id="f-carb" name="carbs_g" placeholder="0"/>
        </div>
        <div class="form-group">
          <label>Fat (g)</label>
          <input type="number" step="0.1" id="f-fat" name="fat_g" placeholder="0"/>
        </div>
      </div>
      <button type="submit" class="btn btn-neon btn-full">Add to Log</button>
    </form>
  </div>
</div>

<style>
@media(max-width:700px){.tracker-cols{grid-template-columns:1fr !important;}}
.food-suggestion{padding:.5rem 1rem;cursor:pointer;font-size:.875rem;color:var(--text);transition:background .15s;}
.food-suggestion:hover{background:var(--surface);}
.meal-section{padding:.5rem 1.25rem;background:var(--dark3);font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);}
.food-entry{display:flex;justify-content:space-between;align-items:center;padding:.65rem 1.25rem;border-bottom:1px solid var(--border);}
.food-entry:last-child{border-bottom:none;}
</style>

<script>
const CALORIE_GOAL = 2000, PROTEIN_GOAL = 150, CARB_GOAL = 250, FAT_GOAL = 65;
let searchTimeout, foodResultsMap = {};

// ---- Food search ----
document.getElementById('food-search').addEventListener('input', e => {
  clearTimeout(searchTimeout);
  const q = e.target.value.trim();
  if (!q) { document.getElementById('food-suggestions').innerHTML = ''; return; }
  searchTimeout = setTimeout(async () => {
    const res   = await fetch(`<?= $siteUrl ?>/api/calories.php?action=foods&q=${encodeURIComponent(q)}`);
    const foods = await res.json();
    foodResultsMap = {};
    const box = document.getElementById('food-suggestions');
    if (!foods.length) {
      box.innerHTML = '<div class="food-suggestion" style="color:var(--muted)">No results</div>';
      return;
    }
    box.innerHTML = foods.map((f, i) => {
      foodResultsMap[i] = f;
      return `<div class="food-suggestion" data-idx="${i}">
        ${f.name}
        <span style="color:var(--muted);font-size:.75rem;float:right;">${f.calories} kcal / ${f.serving_g}g</span>
      </div>`;
    }).join('');
    box.querySelectorAll('.food-suggestion[data-idx]').forEach(el => {
      el.addEventListener('click', () => fillFood(foodResultsMap[el.dataset.idx]));
    });
  }, 300);
});

function fillFood(f) {
  document.getElementById('f-name').value = f.name;
  document.getElementById('f-cal').value  = f.calories;
  document.getElementById('f-prot').value = f.protein_g;
  document.getElementById('f-carb').value = f.carbs_g;
  document.getElementById('f-fat').value  = f.fat_g;
  document.getElementById('food-suggestions').innerHTML = '';
  document.getElementById('food-search').value = '';
}

// ---- Log form submit ----
document.getElementById('log-form').addEventListener('submit', async e => {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('action', 'add');
  fd.append('logged_date', document.getElementById('log-date').value);
  try {
    await postForm('<?= $siteUrl ?>/api/calories.php', fd);
    showToast('Food logged!', 'success');
    closeModal('add-food-modal');
    e.target.reset();
    loadLog();
  } catch(er) {}
});

// ---- Load log ----
async function loadLog() {
  const date = document.getElementById('log-date').value;
  const res     = await fetch(`<?= $siteUrl ?>/api/calories.php?action=log&date=${date}`);
  const entries = await res.json();

  const totCal  = entries.reduce((s,e) => s + parseInt(e.calories), 0);
  const totProt = entries.reduce((s,e) => s + parseFloat(e.protein_g||0), 0);
  const totCarb = entries.reduce((s,e) => s + parseFloat(e.carbs_g||0), 0);
  const totFat  = entries.reduce((s,e) => s + parseFloat(e.fat_g||0), 0);

  drawCalorieRing(totCal, CALORIE_GOAL, 'cal-ring');
  updateMacroBar('prot', totProt, PROTEIN_GOAL, 'g');
  updateMacroBar('carb', totCarb, CARB_GOAL,    'g');
  updateMacroBar('fat',  totFat,  FAT_GOAL,     'g');
  document.getElementById('entry-count').textContent = entries.length + ' entries';

  if (!entries.length) {
    document.getElementById('food-log').innerHTML =
      '<p class="text-muted" style="padding:2rem;text-align:center;">No food logged yet. Add your first meal!</p>';
    return;
  }

  const meals = { breakfast:[], lunch:[], dinner:[], snack:[] };
  entries.forEach(e => (meals[e.meal_type] || meals.snack).push(e));
  const mealLabels = { breakfast:'🌅 Breakfast', lunch:'☀️ Lunch', dinner:'🌙 Dinner', snack:'⚡ Snack' };

  let html = '';
  for (const [type, items] of Object.entries(meals)) {
    if (!items.length) continue;
    html += `<div class="meal-section">${mealLabels[type]}</div>`;
    items.forEach(item => {
      html += `<div class="food-entry">
        <div>
          <strong style="font-size:.9rem;">${item.food_name}</strong>
          <div class="text-muted" style="font-size:.75rem;">
            P: ${Math.round(item.protein_g)}g · C: ${Math.round(item.carbs_g)}g · F: ${Math.round(item.fat_g)}g
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:.75rem;">
          <span style="font-family:'Barlow Condensed',sans-serif;font-size:1.1rem;font-weight:700;color:var(--neon);">${item.calories}</span>
          <span class="text-muted" style="font-size:.7rem;">kcal</span>
          <button class="btn btn-danger btn-sm" onclick="deleteEntry(${item.id})">✕</button>
        </div>
      </div>`;
    });
  }
  document.getElementById('food-log').innerHTML = html;
}

async function deleteEntry(id) {
  const fd = new FormData();
  fd.append('action', 'delete');
  fd.append('id', id);
  try {
    await postForm('<?= $siteUrl ?>/api/calories.php', fd);
    showToast('Entry removed.', 'success');
    loadLog();
  } catch(e) {}
}

document.getElementById('log-date').addEventListener('change', loadLog);
document.addEventListener('DOMContentLoaded', loadLog);
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
