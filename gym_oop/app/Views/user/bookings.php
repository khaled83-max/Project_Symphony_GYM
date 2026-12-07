<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="hero" style="padding:3rem 1.5rem;">
  <div class="container">
    <div class="hero-subtitle">Your sessions</div>
    <h1>My <span>Bookings</span></h1>
    <p>Manage all your confirmed and past sessions.</p>
  </div>
</div>

<div class="container" style="padding:2rem 1.5rem 4rem;">

  <div style="display:flex; gap:.5rem; margin-bottom:1.5rem;">
    <button class="btn btn-neon btn-sm" id="tab-confirmed" onclick="setTab('confirmed')">Confirmed</button>
    <button class="btn btn-ghost btn-sm" id="tab-cancelled" onclick="setTab('cancelled')">Cancelled</button>
  </div>

  <div id="bookings-grid" class="activity-grid">
    <p class="text-muted">Loading…</p>
  </div>

</div>

<script>
let allBookings = [], currentTab = 'confirmed';

function setTab(tab) {
  currentTab = tab;
  ['confirmed','cancelled'].forEach(t => {
    document.getElementById('tab-' + t).className =
      'btn btn-sm ' + (t === tab ? 'btn-neon' : 'btn-ghost');
  });
  renderBookings();
}

function renderBookings() {
  const filtered = allBookings.filter(b => b.status === currentTab);
  const grid     = document.getElementById('bookings-grid');
  if (!filtered.length) {
    grid.innerHTML = `<p class="text-muted">No ${currentTab} bookings.</p>`;
    return;
  }
  const catColors = { Cardio:'neon', Strength:'fire', Yoga:'ice', Pilates:'ice', Combat:'fire' };
  grid.innerHTML = filtered.map(b => `
    <div class="card activity-card">
      <div class="card-cat">${b.category}</div>
      <h3>${b.title}</h3>
      <div class="meta">
        <span>📅 ${b.day_of_week}</span>
        <span>🕐 ${formatTime(b.start_time)}</span>
        <span>📍 ${b.room}</span>
        <span>⏱ ${b.duration_min} min</span>
      </div>
      <p>Trainer: ${b.trainer}</p>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem;">
        <span class="tag tag-${catColors[b.category] || 'muted'}">${b.status}</span>
        ${b.status === 'confirmed'
          ? `<button class="btn btn-danger btn-sm" onclick="cancelBooking(${b.id})">Cancel</button>`
          : ''}
      </div>
    </div>`).join('');
}

async function loadBookings() {
  try {
    const res  = await fetch('<?= $siteUrl ?>/api/bookings.php?action=mine');
    allBookings = await res.json();
    renderBookings();
  } catch(e) { showToast('Failed to load bookings.', 'error'); }
}

async function cancelBooking(id) {
  if (!confirm('Cancel this booking?')) return;
  const fd = new FormData();
  fd.append('action', 'cancel');
  fd.append('booking_id', id);
  try {
    await postForm('<?= $siteUrl ?>/api/bookings.php', fd);
    showToast('Booking cancelled.', 'success');
    loadBookings();
  } catch(e) {}
}

document.addEventListener('DOMContentLoaded', loadBookings);
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
