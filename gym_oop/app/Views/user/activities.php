<?php
// Variables: $activities, $categories, $loggedIn, $siteUrl
require __DIR__ . '/../layouts/header.php';
?>

<div class="hero" style="padding:3.5rem 1.5rem;">
  <div class="container">
    <div class="hero-subtitle">What we offer</div>
    <h1>Our <span>Classes</span></h1>
    <p>From high-intensity cardio to mindful yoga — find your groove.</p>
  </div>
</div>

<div class="container" style="padding:2rem 1.5rem 4rem;">

  <!-- Filter bar -->
  <div style="display:flex; gap:.5rem; flex-wrap:wrap; margin-bottom:2rem; align-items:center;">
    <button class="btn btn-neon btn-sm filter-btn" data-cat="all">All</button>
    <?php foreach ($categories as $cat): ?>
    <button class="btn btn-ghost btn-sm filter-btn" data-cat="<?= htmlspecialchars($cat) ?>">
      <?= htmlspecialchars($cat) ?>
    </button>
    <?php endforeach; ?>
    <input type="text" id="search-input" placeholder="Search classes…"
      style="margin-left:auto; max-width:200px; padding:.4rem .8rem; font-size:.85rem;"/>
  </div>

  <!-- Grid -->
  <div class="activity-grid" id="activity-grid">
    <?php foreach ($activities as $a): ?>
    <div class="card activity-card"
         data-cat="<?= htmlspecialchars($a['category']) ?>"
         data-title="<?= strtolower(htmlspecialchars($a['title'])) ?>">
      <div class="card-cat"><?= htmlspecialchars($a['category']) ?></div>
      <h3><?= htmlspecialchars($a['title']) ?></h3>
      <div class="meta">
        <span>⏱ <?= $a['duration_min'] ?> min</span>
        <span>🔥 <?= $a['calories_burn'] ?> kcal</span>
        <span>👤 <?= htmlspecialchars($a['trainer']) ?></span>
        <span>🏷 <?= $a['max_spots'] ?> spots</span>
      </div>
      <p><?= htmlspecialchars($a['description']) ?></p>
      <div style="display:flex; gap:.5rem; margin-top:1rem;">
        <button class="btn btn-neon btn-sm"
          onclick="openBookModal(<?= $a['id'] ?>, '<?= addslashes($a['title']) ?>')">Book Now</button>
        <a href="<?= $siteUrl ?>/schedule.php" class="btn btn-ghost btn-sm">Schedule</a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

</div>

<!-- Book Modal -->
<div class="modal-overlay" id="book-modal">
  <div class="modal">
    <div class="modal-header">
      <h3 id="modal-title">Book Class</h3>
      <button class="modal-close" onclick="closeModal('book-modal')">✕</button>
    </div>
    <p class="text-muted mb-2">Choose a schedule slot to book.</p>
    <div id="modal-slots"><p class="text-muted">Loading slots…</p></div>
  </div>
</div>

<script>
// Category filter
document.querySelectorAll('.filter-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('btn-neon'));
    btn.classList.add('btn-neon');
    const cat = btn.dataset.cat;
    document.querySelectorAll('.activity-card').forEach(card => {
      card.style.display = (cat === 'all' || card.dataset.cat === cat) ? '' : 'none';
    });
  });
});

// Search
document.getElementById('search-input').addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  document.querySelectorAll('.activity-card').forEach(card => {
    card.style.display = card.dataset.title.includes(q) ? '' : 'none';
  });
});

// Open booking modal
async function openBookModal(activityId, title) {
  <?php if (!$loggedIn): ?>
    window.location.href = '<?= $siteUrl ?>/login.php';
    return;
  <?php endif; ?>

  document.getElementById('modal-title').textContent = 'Book: ' + title;
  document.getElementById('modal-slots').innerHTML = '<p class="text-muted">Loading…</p>';
  openModal('book-modal');

  try {
    const res   = await fetch('<?= $siteUrl ?>/api/schedules.php?action=list');
    const all   = await res.json();
    const slots = all.filter(s => s.title === title);

    if (!slots.length) {
      document.getElementById('modal-slots').innerHTML = '<p class="text-muted">No schedule slots found for this class.</p>';
      return;
    }

    document.getElementById('modal-slots').innerHTML = slots.map(s => `
      <div style="display:flex;justify-content:space-between;align-items:center;padding:.75rem 0;border-bottom:1px solid var(--border);">
        <div>
          <strong>${s.day_of_week}</strong>
          <div class="text-muted" style="font-size:.8rem;">
            ${formatTime(s.start_time)} – ${formatTime(s.end_time)} · ${s.room}
          </div>
          <div class="text-muted" style="font-size:.75rem;">${s.booked}/${s.max_spots} booked</div>
        </div>
        <button class="btn btn-neon btn-sm"
          ${s.booked >= s.max_spots ? 'disabled style="opacity:.4"' : ''}
          onclick="bookSlot(${s.id})">
          ${s.booked >= s.max_spots ? 'Full' : 'Book'}
        </button>
      </div>`).join('');
  } catch(e) { showToast('Failed to load slots.', 'error'); }
}

async function bookSlot(scheduleId) {
  const fd = new FormData();
  fd.append('action', 'book');
  fd.append('schedule_id', scheduleId);
  try {
    const data = await postForm('<?= $siteUrl ?>/api/bookings.php', fd);
    showToast(data.message || 'Booked!', 'success');
    closeModal('book-modal');
  } catch(e) {}
}
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
