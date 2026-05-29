// EcoTrack — main.js

document.addEventListener('DOMContentLoaded', () => {
  initTheme();
  initNavbar();
  initFlash();
  initReveal();
  initLeafParticles();
  initPageLoader();
  initPasswordToggles();
  initAvatarMenu();
  initChartDefaults();
});

/* ── Theme ─────────────────────────────────────────────────── */
function initTheme() {
  const btn = document.getElementById('themeToggle');
  if (!btn) return;
  btn.addEventListener('click', () => {
    fetch('/ecotrack/api/set-theme.php', { method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'theme=' + (document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark')
    }).then(r => r.json()).then(d => {
      document.documentElement.dataset.theme = d.theme;
      document.body.className = 'theme-' + d.theme;
      btn.innerHTML = d.theme === 'dark' ? '<i class="fa fa-sun"></i>' : '<i class="fa fa-moon"></i>';
      showToast(d.theme === 'dark' ? '🌙 Dark mode on' : '☀️ Light mode on', 'info');
    });
  });
}

/* ── Navbar scroll + hamburger ─────────────────────────────── */
function initNavbar() {
  const navbar = document.getElementById('navbar');
  const hamburger = document.getElementById('hamburger');
  const navLinks  = document.getElementById('navLinks');
  if (navbar) {
    window.addEventListener('scroll', () => {
      navbar.classList.toggle('scrolled', window.scrollY > 20);
    });
  }
  if (hamburger && navLinks) {
    hamburger.addEventListener('click', () => {
      hamburger.classList.toggle('open');
      navLinks.classList.toggle('open');
    });
  }
}

/* ── Auto-dismiss flash ─────────────────────────────────────── */
function initFlash() {
  const f = document.getElementById('globalFlash');
  if (f) setTimeout(() => f.style.animation = 'slideOutRight .4s ease forwards', 4000);
}

/* ── Scroll reveal ──────────────────────────────────────────── */
function initReveal() {
  const els = document.querySelectorAll('.reveal');
  if (!els.length) return;
  const obs = new IntersectionObserver(entries => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); obs.unobserve(e.target); } });
  }, { threshold: 0.1 });
  els.forEach(el => obs.observe(el));
}

/* ── Floating leaf particles ────────────────────────────────── */
function initLeafParticles() {
  const emojis = ['🍃','🌿','♻️','🌱'];
  for (let i = 0; i < 8; i++) {
    const el = document.createElement('div');
    el.className = 'leaf-particle';
    el.textContent = emojis[i % emojis.length];
    el.style.cssText = `
      left:${Math.random()*100}vw;
      top:${Math.random()*100}vh;
      animation-duration:${8+Math.random()*12}s;
      animation-delay:${Math.random()*8}s;
      font-size:${0.7+Math.random()*0.8}rem;
    `;
    document.body.appendChild(el);
  }
}

/* ── Page loader ────────────────────────────────────────────── */
function initPageLoader() {
  const loader = document.getElementById('pageLoader');
  if (loader) {
    window.addEventListener('load', () => {
      setTimeout(() => loader.classList.add('done'), 600);
      setTimeout(() => loader.remove(), 1100);
    });
  }
}

/* ── Password toggle ────────────────────────────────────────── */
function initPasswordToggles() {
  document.querySelectorAll('.toggle-pass').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.closest('.input-icon').querySelector('input');
      const isPass = input.type === 'password';
      input.type = isPass ? 'text' : 'password';
      btn.innerHTML = isPass ? '<i class="fa fa-eye-slash"></i>' : '<i class="fa fa-eye"></i>';
    });
  });
}

/* ── Avatar dropdown ────────────────────────────────────────── */
function initAvatarMenu() {
  const wrap = document.getElementById('avatarMenu');
  if (!wrap) return;
  wrap.addEventListener('click', e => {
    if (e.target.closest('.avatar-dropdown a')) return;
    wrap.classList.toggle('open');
  });
  document.addEventListener('click', e => {
    if (wrap && !wrap.contains(e.target)) wrap.classList.remove('open');
  });
}

/* ── Chart.js global defaults ───────────────────────────────── */
function initChartDefaults() {
  if (typeof Chart === 'undefined') return;
  const isDark = document.documentElement.dataset.theme === 'dark';
  Chart.defaults.color = isDark ? '#7aad8a' : '#4b7a5c';
  Chart.defaults.borderColor = isDark ? 'rgba(34,197,94,.1)' : 'rgba(34,197,94,.12)';
  Chart.defaults.font.family = "'DM Sans', sans-serif";
  Chart.defaults.plugins.legend.labels.boxRadius = 6;
}

/* ── Toast helper ───────────────────────────────────────────── */
function showToast(msg, type = 'info', duration = 3500) {
  let stack = document.querySelector('.toast-stack');
  if (!stack) { stack = document.createElement('div'); stack.className = 'toast-stack'; document.body.appendChild(stack); }
  const icons = { success: '✅', error: '❌', info: 'ℹ️', warning: '⚠️' };
  const t = document.createElement('div');
  t.className = 'toast';
  t.innerHTML = `<span>${icons[type]||'ℹ️'}</span><span>${msg}</span>`;
  stack.appendChild(t);
  setTimeout(() => {
    t.classList.add('removing');
    setTimeout(() => t.remove(), 350);
  }, duration);
}
window.showToast = showToast;

/* ── Confirm modal helper ───────────────────────────────────── */
function confirmAction(message, onConfirm) {
  let overlay = document.getElementById('confirmOverlay');
  if (!overlay) {
    overlay = document.createElement('div');
    overlay.id = 'confirmOverlay';
    overlay.className = 'modal-overlay';
    overlay.innerHTML = `
      <div class="modal" style="max-width:400px;text-align:center;">
        <div style="font-size:2.5rem;margin-bottom:16px;">⚠️</div>
        <h3 id="confirmMsg" style="margin-bottom:24px;font-size:1.1rem;"></h3>
        <div style="display:flex;gap:12px;justify-content:center;">
          <button class="btn btn-outline" id="confirmNo">Cancel</button>
          <button class="btn btn-danger" id="confirmYes">Confirm</button>
        </div>
      </div>`;
    document.body.appendChild(overlay);
    document.getElementById('confirmNo').addEventListener('click', () => overlay.classList.remove('open'));
  }
  document.getElementById('confirmMsg').textContent = message;
  overlay.classList.add('open');
  const yes = document.getElementById('confirmYes');
  const newYes = yes.cloneNode(true);
  yes.parentNode.replaceChild(newYes, yes);
  newYes.addEventListener('click', () => { overlay.classList.remove('open'); onConfirm(); });
}
window.confirmAction = confirmAction;

/* ── Animated counter ───────────────────────────────────────── */
function animateCount(el, target, duration = 1200, suffix = '') {
  let start = 0, startTime = null;
  const step = ts => {
    if (!startTime) startTime = ts;
    const progress = Math.min((ts - startTime) / duration, 1);
    const ease = 1 - Math.pow(1 - progress, 3);
    el.textContent = Math.floor(ease * target) + suffix;
    if (progress < 1) requestAnimationFrame(step);
    else el.textContent = target + suffix;
  };
  requestAnimationFrame(step);
}
window.animateCount = animateCount;

/* ── Circle progress draw ───────────────────────────────────── */
function drawCircleProgress(id, pct, color = '#22c55e') {
  const svg = document.getElementById(id);
  if (!svg) return;
  const r = 70, cx = 80, cy = 80;
  const circumference = 2 * Math.PI * r;
  const fill = svg.querySelector('.fill');
  fill.setAttribute('stroke', color);
  fill.setAttribute('stroke-dasharray', circumference);
  fill.setAttribute('stroke-dashoffset', circumference);
  setTimeout(() => {
    const offset = circumference - (pct / 100) * circumference;
    fill.style.strokeDashoffset = offset;
  }, 300);
}
window.drawCircleProgress = drawCircleProgress;

/* ── AJAX form submit helper ────────────────────────────────── */
function ajaxForm(formId, url, onSuccess, onError) {
  const form = document.getElementById(formId);
  if (!form) return;
  form.addEventListener('submit', async e => {
    e.preventDefault();
    const btn = form.querySelector('[type=submit]');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Processing…';
    try {
      const res = await fetch(url, { method: 'POST', body: new FormData(form) });
      const data = await res.json();
      if (data.success) { onSuccess(data); }
      else { onError(data.message || 'Something went wrong.'); }
    } catch { onError('Network error. Please try again.'); }
    finally { btn.disabled = false; btn.innerHTML = orig; }
  });
}
window.ajaxForm = ajaxForm;

/* ── Filter/sort tables ─────────────────────────────────────── */
function filterTable(inputId, tableId) {
  const input = document.getElementById(inputId);
  const table = document.getElementById(tableId);
  if (!input || !table) return;
  input.addEventListener('input', () => {
    const q = input.value.toLowerCase();
    table.querySelectorAll('tbody tr').forEach(row => {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}
window.filterTable = filterTable;

/* ── Date range highlight ───────────────────────────────────── */
document.querySelectorAll('input[type=date]').forEach(inp => {
  inp.addEventListener('focus', () => inp.style.borderColor = 'var(--green)');
  inp.addEventListener('blur',  () => inp.style.borderColor = '');
});
