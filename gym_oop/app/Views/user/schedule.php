<?php
// Variables: $siteUrl, $loggedIn
require __DIR__ . '/../layouts/header.php';
$days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
?>

<div class="hero" style="padding:3rem 1.5rem;">
  <div class="container">
    <div class="hero-subtitle">Plan your week</div>
    <h1>Class <span>Schedule</span></h1>
    <p>Pick a day and book your session on the spot.</p>
  </div>
</div>

<div class="container" style="padding:2rem 1.5rem 4rem;">

  <!-- Day tabs -->
  <div style="display:flex; gap:.5rem; flex-wrap:wrap; margin-bottom:2rem;">
    <?php foreach ($days as $i => $day): ?>
    <button class="btn btn-sm <?= $i===0 ? 'btn-neon' : 'btn-ghost' ?> day-btn" data-day="<?= $day ?>">
      <?= substr($day, 0, 3) ?>
    </button>
    <?php endforeach; ?>
  </div>

  <div class="card" style="padding:0; overflow:hidden;">
    <table class="timetable" id="schedule-table">
      <thead>
        <tr>
          <th>Time</th><th>Class</th><th>Category</th><th>Trainer</th>
          <th>Room</th><th>Duration</th><th>Burn</th><th>Spots</th><th></th>
        </tr>
      </thead>
      <tbody id="schedule-body">
        <tr><td colspan="9" class="text-muted" style="text-align:center;padding:2rem;">Loading…</td></tr>
      </tbody>
    </table>
  </div>

</div>

<script>
const DAYS = <?= json_encode($days) ?>;
let currentDay = DAYS[0];

async function loadSchedule(day) {
  currentDay = day;
  const tbody = document.getElementById('schedule-body');
  tbody.innerHTML = '<tr><td colspan="9" class="text-muted" style="text-align:center;padding:2rem;">Loading…</td></tr>';

  try {
    const res   = await fetch(`<?= $siteUrl ?>/api/schedules.php?action=list&day=${day}`);
    const slots = await res.json();

    if (!slots.length) {
      tbody.innerHTML = `<tr><td colspan="9" class="text-muted" style="text-align:center;padding:2rem;">No classes on ${day}.</td></tr>`;
      return;
    }

    const catColors = { Cardio:'neon', Strength:'fire', Yoga:'ice', Pilates:'ice', Combat:'fire' };

    tbody.innerHTML = slots.map(s => {
      const full  = s.booked >= s.max_spots;
      const color = catColors[s.category] || 'muted';
      return `<tr>
        <td>
          <strong>${formatTime(s.start_time)}</strong><br/>
          <span style="font-size:.75rem;color:var(--muted)">${formatTime(s.end_time)}</span>
        </td>
        <td><strong>${s.title}</strong></td>
        <td><span class="tag tag-${color}">${s.category}</span></td>
        <td>${s.trainer}</td>
        <td>${s.room}</td>
        <td>${s.duration_min} min</td>
        <td>🔥 ${s.calories_burn}</td>
        <td style="color:${full ? 'var(--danger)' : 'var(--success)'};font-weight:600;">
          ${s.booked}/${s.max_spots}
        </td>
        <td>
          <button class="btn btn-neon btn-sm"
            ${full ? 'disabled style="opacity:.4"' : ''}
            onclick="bookSlot(${s.id}, '${s.title.replace(/'/g,"\\'")}')">
            ${full ? 'Full' : 'Book'}
          </button>
        </td>
      </tr>`;
    }).join('');
  } catch(e) { showToast('Failed to load schedule.', 'error'); }
}

document.querySelectorAll('.day-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.day-btn').forEach(b => {
      b.classList.remove('btn-neon'); b.classList.add('btn-ghost');
    });
    btn.classList.remove('btn-ghost'); btn.classList.add('btn-neon');
    loadSchedule(btn.dataset.day);
  });
});

async function bookSlot(scheduleId, title) {
  <?php if (!$loggedIn): ?>
    window.location.href = '<?= $siteUrl ?>/login.php';
    return;
  <?php endif; ?>
  const fd = new FormData();
  fd.append('action', 'book');
  fd.append('schedule_id', scheduleId);
  try {
    const data = await postForm('<?= $siteUrl ?>/api/bookings.php', fd);
    showToast('✅ ' + title + ' booked!', 'success');
    loadSchedule(currentDay);
  } catch(e) {}
}

loadSchedule(DAYS[0]);
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
