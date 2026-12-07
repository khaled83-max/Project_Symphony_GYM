// ============================================================
//  GymPulse — Main JavaScript (js/app.js)
// ============================================================

// ---- Toast notifications ----
function showToast(message, type = 'success') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.textContent = message;
  container.appendChild(toast);
  setTimeout(() => toast.remove(), 3500);
}

// ---- Modal helpers ----
function openModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.add('open');
}
function closeModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.remove('open');
}
// Close modal on overlay click
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
  }
});
// Close modal on Escape
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
  }
});

// ---- Active nav link ----
function setActiveNav() {
  const path = window.location.pathname;
  document.querySelectorAll('.nav-links a, .sidebar a').forEach(a => {
    a.classList.remove('active');
    if (a.getAttribute('href') && path.endsWith(a.getAttribute('href').split('/').pop())) {
      a.classList.add('active');
    }
  });
}
document.addEventListener('DOMContentLoaded', setActiveNav);

// ---- API helper ----
async function api(url, options = {}) {
  try {
    const res = await fetch(url, {
      headers: { 'Content-Type': 'application/json', ...options.headers },
      ...options
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Request failed');
    return data;
  } catch (err) {
    showToast(err.message, 'error');
    throw err;
  }
}

// ---- POST form data ----
async function postForm(url, formData) {
  try {
    const res = await fetch(url, { method: 'POST', body: formData });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Request failed');
    return data;
  } catch (err) {
    showToast(err.message, 'error');
    throw err;
  }
}

// ---- Category badge color ----
function categoryColor(cat) {
  const map = {
    'Cardio':   'neon',
    'Strength': 'fire',
    'Yoga':     'ice',
    'Pilates':  'ice',
    'Combat':   'fire',
  };
  return map[cat] || 'muted';
}

// ---- Format time ----
function formatTime(t) {
  if (!t) return '';
  const [h, m] = t.split(':');
  const hour = parseInt(h);
  return `${hour % 12 || 12}:${m} ${hour >= 12 ? 'PM' : 'AM'}`;
}

// ---- Calorie ring (SVG donut) ----
function drawCalorieRing(consumed, goal, containerId) {
  const container = document.getElementById(containerId);
  if (!container) return;
  const pct = Math.min(consumed / goal, 1);
  const r = 60, cx = 80, cy = 80;
  const circ = 2 * Math.PI * r;
  const dash = pct * circ;
  const color = pct < .75 ? '#E8FF00' : pct < 1 ? '#FF9900' : '#EF4444';
  container.innerHTML = `
    <svg width="160" height="160" viewBox="0 0 160 160">
      <circle cx="${cx}" cy="${cy}" r="${r}" fill="none" stroke="#2E2E2E" stroke-width="12"/>
      <circle cx="${cx}" cy="${cy}" r="${r}" fill="none"
        stroke="${color}" stroke-width="12"
        stroke-dasharray="${dash.toFixed(1)} ${circ.toFixed(1)}"
        stroke-dashoffset="${circ / 4}"
        stroke-linecap="round"
        style="transition: stroke-dasharray .6s ease"/>
      <text x="${cx}" y="${cy - 8}" text-anchor="middle" fill="#F2F2F2"
        style="font-family:'Barlow Condensed',sans-serif;font-size:1.5rem;font-weight:800">
        ${consumed.toLocaleString()}
      </text>
      <text x="${cx}" y="${cy + 14}" text-anchor="middle" fill="#888" style="font-size:.7rem">
        / ${goal.toLocaleString()} kcal
      </text>
    </svg>`;
}

// ---- Macro bar ----
function updateMacroBar(id, value, max, unit) {
  const bar = document.getElementById(id + '-bar');
  const lbl = document.getElementById(id + '-lbl');
  if (bar) bar.style.width = `${Math.min((value / max) * 100, 100)}%`;
  if (lbl) lbl.textContent = `${Math.round(value)}${unit} / ${max}${unit}`;
}

// ---- Confirm delete ----
function confirmDelete(message, callback) {
  if (window.confirm(message || 'Are you sure?')) callback();
}

// ---- Day filter tabs ----
function initDayTabs(onSelect) {
  document.querySelectorAll('[data-day]').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-day]').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      onSelect(btn.dataset.day);
    });
  });
}

// ---- Search / filter ----
function filterTable(inputId, tableId) {
  const input = document.getElementById(inputId);
  if (!input) return;
  input.addEventListener('input', () => {
    const q = input.value.toLowerCase();
    document.querySelectorAll(`#${tableId} tbody tr`).forEach(row => {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}

// ---- Animate numbers on load ----
function animateNumber(el, target, duration = 800) {
  const start = performance.now();
  const update = now => {
    const pct = Math.min((now - start) / duration, 1);
    el.textContent = Math.round(target * pct).toLocaleString();
    if (pct < 1) requestAnimationFrame(update);
  };
  requestAnimationFrame(update);
}
function animateAllStats() {
  document.querySelectorAll('.stat-value[data-val]').forEach(el => {
    animateNumber(el, parseInt(el.dataset.val));
  });
}
document.addEventListener('DOMContentLoaded', animateAllStats);
