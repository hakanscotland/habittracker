/**
 * HabitTracker — Main JavaScript
 * Handles: navbar, modals, check-in, CRUD, confetti, toast
 */

'use strict';

/* ================================================
   UTILS
   ================================================ */
const qs  = (sel, ctx = document) => ctx.querySelector(sel);
const qsa = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];

function showToast(msg, type = 'success') {
  const t = qs('#toast');
  if (!t) return;
  t.textContent = msg;
  t.className   = `toast show ${type}`;
  clearTimeout(t._tid);
  t._tid = setTimeout(() => { t.className = 'toast'; }, 3000);
}

/* ================================================
   NAVBAR — scroll shadow + hamburger
   ================================================ */
(function initNavbar() {
  const nav     = qs('#navbar');
  const burger  = qs('#hamburger');
  const links   = qs('#navLinks');
  const overlay = qs('#navOverlay');
  if (!nav) return;

  // Scroll shadow
  window.addEventListener('scroll', () => {
    nav.classList.toggle('scrolled', window.scrollY > 10);
  }, { passive: true });

  // Hamburger toggle
  if (burger && links) {
    const toggle = (open) => {
      burger.classList.toggle('open', open);
      links.classList.toggle('open', open);
      overlay.classList.toggle('show', open);
      burger.setAttribute('aria-expanded', String(open));
    };
    burger.addEventListener('click', () => toggle(!burger.classList.contains('open')));
    overlay.addEventListener('click', () => toggle(false));
    links.addEventListener('click', e => {
      if (e.target.closest('.nav-link')) toggle(false);
    });
  }

  // Radio label visual
  qsa('.radio-label input[type=radio]').forEach(r => {
    r.addEventListener('change', () => {
      r.closest('.lang-radio-group')
        .querySelectorAll('.radio-label').forEach(l => l.classList.remove('checked'));
      r.closest('.radio-label').classList.add('checked');
    });
  });
})();

/* ================================================
   EYE TOGGLE (password show/hide)
   ================================================ */
document.querySelectorAll('.eye-toggle').forEach(btn => {
  btn.addEventListener('click', () => {
    const inp = document.getElementById(btn.dataset.target);
    if (inp) inp.type = inp.type === 'password' ? 'text' : 'password';
  });
});

/* ================================================
   AUTH FORM — submit loader
   ================================================ */
(function initAuthForms() {
  ['loginForm','registerForm'].forEach(id => {
    const form = qs(`#${id}`);
    if (!form) return;
    form.addEventListener('submit', () => {
      const btn    = form.querySelector('.btn-primary');
      const text   = btn?.querySelector('.btn-text');
      const loader = btn?.querySelector('.btn-loader');
      if (btn)    btn.disabled = true;
      if (text)   text.hidden  = true;
      if (loader) loader.hidden = false;
    });
  });
})();

/* ================================================
   DASHBOARD — only runs on dashboard.php
   ================================================ */
(function initDashboard() {
  const habitModal   = qs('#habitModal');
  const deleteModal  = qs('#deleteModal');
  if (!habitModal)   return;          // not on dashboard

  const HT = window.HT || { lang: {}, apiBase: '' };

  // ── Helper: build API URL ───────────────────────────────────────────
  function apiUrl(path) {
    const base = HT.apiBase.replace(/\/pages\/?$/, '');
    return `${base}/api/${path}`;
  }

  // ── Open / close modals ─────────────────────────────────────────────
  function openModal(dialog) {
    dialog.showModal();
    dialog.querySelector('[autofocus], input, button.btn-primary')?.focus();
  }
  function closeModal(dialog) { dialog.close(); }

  // Close on backdrop click
  [habitModal, deleteModal].forEach(m => {
    if (!m) return;
    m.addEventListener('click', e => { if (e.target === m) closeModal(m); });
  });

  qs('#modalClose')?.addEventListener('click',  () => closeModal(habitModal));
  qs('#modalCancel')?.addEventListener('click', () => closeModal(habitModal));

  // ── Add Habit Buttons ───────────────────────────────────────────────
  function openAddHabit() {
    qs('#modalTitle').textContent = HT.lang.add_habit || 'Add Habit';
    qs('#habitId').value   = '';
    qs('#habitName').value = '';
    qs('#habitIcon').value = '⭐';
    qs('#habitColor').value = '#6366f1';
    qs('#habitTarget').value = '30';
    qsa('.target-chip').forEach(c => c.classList.toggle('active', c.dataset.days === '30'));
    openModal(habitModal);
  }

  qs('#addHabitBtn')?.addEventListener('click', openAddHabit);
  qs('#addHabitBtnEmpty')?.addEventListener('click', openAddHabit);

  // ── Emoji quick-pick ────────────────────────────────────────────────
  qsa('.emoji-pick').forEach(btn => {
    btn.addEventListener('click', () => {
      qs('#habitIcon').value = btn.dataset.emoji;
    });
  });

  // ── Target chips ────────────────────────────────────────────────────
  qsa('.target-chip').forEach(chip => {
    chip.addEventListener('click', () => {
      qsa('.target-chip').forEach(c => c.classList.remove('active'));
      chip.classList.add('active');
      qs('#habitTarget').value = chip.dataset.days;
    });
  });

  // ── Edit button → open modal with data ──────────────────────────────
  document.addEventListener('click', e => {
    const btn = e.target.closest('.edit-btn');
    if (!btn) return;
    const card = btn.closest('.habit-card');
    if (!card) return;

    qs('#modalTitle').textContent = HT.lang.edit_habit || 'Edit Habit';
    qs('#habitId').value          = card.dataset.id;
    qs('#habitName').value        = card.dataset.name;
    qs('#habitIcon').value        = card.dataset.icon;
    qs('#habitColor').value       = card.dataset.color;
    qs('#habitTarget').value      = card.dataset.target;

    qsa('.target-chip').forEach(c =>
      c.classList.toggle('active', c.dataset.days === card.dataset.target)
    );
    openModal(habitModal);
  });

  // ── Save habit (create or update) ───────────────────────────────────
  qs('#habitForm')?.addEventListener('submit', async e => {
    e.preventDefault();
    const form   = e.target;
    const id     = qs('#habitId').value;
    const method = id ? 'PUT' : 'POST';
    const saveBtn = qs('#habitSave');

    const payload = {
      id:          id ? parseInt(id) : undefined,
      name:        qs('#habitName').value.trim(),
      icon:        qs('#habitIcon').value.trim() || '⭐',
      color:       qs('#habitColor').value,
      target_days: parseInt(qs('#habitTarget').value) || 30,
    };

    if (!payload.name) {
      showToast(HT.lang.err_required || 'Name required', 'error');
      return;
    }

    saveBtn.disabled = true;
    try {
      const res  = await fetch(apiUrl('habits.php'), {
        method,
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(payload),
        credentials: 'same-origin',
      });
      const data = await res.json();

      if (data.success) {
        closeModal(habitModal);
        showToast(HT.lang.success || '✓', 'success');
        setTimeout(() => location.reload(), 800);
      } else {
        showToast(data.message || HT.lang.err_server, 'error');
      }
    } catch {
      showToast(HT.lang.err_server, 'error');
    } finally {
      saveBtn.disabled = false;
    }
  });

  // ── Delete ───────────────────────────────────────────────────────────
  let pendingDeleteId = null;

  document.addEventListener('click', e => {
    const btn = e.target.closest('.delete-btn');
    if (!btn) return;
    pendingDeleteId = btn.dataset.id;
    openModal(deleteModal);
  });

  qs('#deleteCancelBtn')?.addEventListener('click', () => {
    pendingDeleteId = null;
    closeModal(deleteModal);
  });

  qs('#deleteConfirmBtn')?.addEventListener('click', async () => {
    if (!pendingDeleteId) return;
    const btn = qs('#deleteConfirmBtn');
    btn.disabled = true;
    try {
      const res  = await fetch(`${apiUrl('habits.php')}?id=${pendingDeleteId}`, {
        method: 'DELETE', credentials: 'same-origin',
      });
      const data = await res.json();
      if (data.success) {
        closeModal(deleteModal);
        showToast('🗑️ Deleted', 'success');
        // Remove card from DOM
        const card = qs(`.habit-card[data-id="${pendingDeleteId}"]`);
        if (card) { card.style.opacity = '0'; card.style.transform = 'scale(.95)'; setTimeout(() => card.remove(), 300); }
      } else {
        showToast(data.message || HT.lang.err_server, 'error');
      }
    } catch {
      showToast(HT.lang.err_server, 'error');
    } finally {
      btn.disabled = false;
      pendingDeleteId = null;
    }
  });

  // ── Check-in ─────────────────────────────────────────────────────────
  document.addEventListener('click', async e => {
    const btn = e.target.closest('.checkin-btn');
    if (!btn || btn.dataset.done === '1') return;
    if (btn.dataset.loading) return;

    const habitId = btn.dataset.id;
    btn.dataset.loading = '1';
    btn.disabled = true;
    const origText = btn.textContent;
    btn.textContent = '⏳';

    try {
      const res  = await fetch(apiUrl('checkin.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ habit_id: parseInt(habitId) }),
        credentials: 'same-origin',
      });
      const data = await res.json();

      if (data.success) {
        // Update button
        btn.textContent    = HT.lang.completed || 'Completed ✓';
        btn.className      = 'btn btn-sm btn-done checkin-btn done-anim';
        btn.dataset.done   = '1';
        btn.disabled       = false;

        // Update card state
        const card = btn.closest('.habit-card');
        if (card) {
          card.classList.add('done');
          // Update streak display
          const streakNums = card.querySelectorAll('.streak-num');
          if (streakNums[0]) streakNums[0].textContent = data.current_streak;
          if (streakNums[1]) streakNums[1].textContent = data.longest_streak;

          // Activate streak badge
          const badge = card.querySelector('.streak-badge');
          if (badge && data.current_streak > 0) badge.classList.add('active');

          // Update progress bar
          const target = parseInt(card.dataset.target) || 30;
          const pct    = Math.min(100, Math.round((data.current_streak / target) * 100));
          const fill   = card.querySelector('.progress-fill');
          const pctLbl = card.querySelector('.progress-pct');
          if (fill)   fill.style.width = pct + '%';
          if (pctLbl) pctLbl.textContent = pct + '%';
        }

        showToast('🔥 +1 streak!', 'success');

        // New badges?
        if (data.new_badges && data.new_badges.length > 0) {
          setTimeout(() => {
            launchConfetti();
            showToast('🏆 ' + (HT.lang.goal_reached || 'Goal Reached!'), 'success');
          }, 600);
        }

      } else {
        showToast(data.message || HT.lang.err_server, 'error');
        btn.textContent = origText;
        btn.disabled    = false;
        delete btn.dataset.loading;
      }
    } catch {
      showToast(HT.lang.err_server, 'error');
      btn.textContent = origText;
      btn.disabled    = false;
      delete btn.dataset.loading;
    }
  });

})();

/* ================================================
   CONFETTI
   ================================================ */
function launchConfetti() {
  const canvas = qs('#confettiCanvas');
  if (!canvas) return;
  const ctx    = canvas.getContext('2d');
  canvas.width  = window.innerWidth;
  canvas.height = window.innerHeight;

  const colors  = ['#6366f1','#8b5cf6','#ec4899','#10b981','#f59e0b','#60a5fa'];
  const pieces  = Array.from({ length: 120 }, () => ({
    x:    Math.random() * canvas.width,
    y:    Math.random() * -canvas.height,
    w:    Math.random() * 10 + 5,
    h:    Math.random() * 6  + 3,
    r:    Math.random() * Math.PI * 2,
    vx:   (Math.random() - .5) * 4,
    vy:   Math.random() * 4 + 2,
    vr:   (Math.random() - .5) * .2,
    c:    colors[Math.floor(Math.random() * colors.length)],
  }));

  let frame, elapsed = 0;
  const DURATION = 3500;
  const start    = performance.now();

  function draw(now) {
    elapsed = now - start;
    if (elapsed > DURATION) {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      cancelAnimationFrame(frame);
      return;
    }
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    const alpha = elapsed < 2500 ? 1 : 1 - (elapsed - 2500) / 1000;
    ctx.globalAlpha = alpha;

    pieces.forEach(p => {
      p.x  += p.vx;
      p.y  += p.vy;
      p.r  += p.vr;
      if (p.y > canvas.height + 20) p.y = -20;

      ctx.save();
      ctx.translate(p.x, p.y);
      ctx.rotate(p.r);
      ctx.fillStyle = p.c;
      ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
      ctx.restore();
    });
    frame = requestAnimationFrame(draw);
  }
  frame = requestAnimationFrame(draw);
}
