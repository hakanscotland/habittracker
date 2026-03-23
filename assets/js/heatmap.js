/**
 * HabitTracker — Activity Heatmap (GitHub-style)
 * No external dependencies.
 * Reads: #heatmapContainer[data-dates][data-color]
 */

'use strict';

(function initHeatmap() {
  const container = document.getElementById('heatmapContainer');
  if (!container) return;

  const rawDates  = JSON.parse(container.dataset.dates  || '[]');
  const color     = container.dataset.color || '#6366f1';
  const dateSet   = new Set(rawDates);

  const WEEKS     = 53;
  const DAYS      = 7;
  const CELL_SIZE = 14;
  const CELL_GAP  = 3;
  const STEP      = CELL_SIZE + CELL_GAP;

  const MONTH_LABELS = {
    tr: ['Oca','Şub','Mar','Nis','May','Haz','Tem','Ağu','Eyl','Eki','Kas','Ara'],
    en: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
  };
  const DAY_LABELS = {
    tr: ['Pzt','','Çar','','Cum','','Paz'],
    en: ['Mon','','Wed','','Fri','','Sun'],
  };

  const lang   = (document.documentElement.lang || 'tr').toLowerCase() === 'en' ? 'en' : 'tr';
  const months = MONTH_LABELS[lang];
  const dayLbl = DAY_LABELS[lang];

  // ── Build grid of dates: from 52 weeks ago until today ──────────────
  // Start from the Monday 52 weeks before today
  const today    = new Date();
  today.setHours(0,0,0,0);

  // Go back to Monday of 52 weeks ago
  const startDate = new Date(today);
  startDate.setDate(today.getDate() - today.getDay() + 1 - (52 * 7)); // Monday
  if (startDate.getDay() !== 1) {
    // Adjust to nearest past Monday
    const dow = startDate.getDay();
    startDate.setDate(startDate.getDate() - (dow === 0 ? 6 : dow - 1));
  }

  // ── SVG dimensions ───────────────────────────────────────────────────
  const svgW  = WEEKS * STEP + 32;        // 32px for day labels
  const svgH  = DAYS * STEP + 28;         // 28px for month labels

  const svgNS = 'http://www.w3.org/2000/svg';
  const svg   = document.createElementNS(svgNS, 'svg');
  svg.setAttribute('viewBox', `0 0 ${svgW} ${svgH}`);
  svg.style.width  = '100%';
  svg.style.height = 'auto';
  svg.style.minWidth = svgW + 'px';
  svg.style.display = 'block';

  // ── Day labels (left column) ─────────────────────────────────────────
  dayLbl.forEach((label, i) => {
    if (!label) return;
    const t = document.createElementNS(svgNS, 'text');
    t.setAttribute('x', 0);
    t.setAttribute('y', 28 + i * STEP + CELL_SIZE * 0.75);
    t.setAttribute('font-size', '9');
    t.setAttribute('fill', '#64748b');
    t.setAttribute('font-family', 'Inter, sans-serif');
    t.textContent = label;
    svg.appendChild(t);
  });

  // ── Draw cells ───────────────────────────────────────────────────────
  const cur   = new Date(startDate);
  let monthTrack = {};

  for (let week = 0; week < WEEKS; week++) {
    for (let day = 0; day < DAYS; day++) {
      const dateStr = formatDate(cur);
      const filled  = dateSet.has(dateStr);
      const isToday = dateStr === formatDate(today);
      const isFuture = cur > today;

      const x = 30 + week * STEP;
      const y = 28 + day * STEP;

      // Track month label position
      if (day === 0) {
        const mo = cur.getMonth();
        if (!monthTrack[mo]) {
          monthTrack[mo] = x;
        }
      }

      if (!isFuture) {
        const rect = document.createElementNS(svgNS, 'rect');
        rect.setAttribute('x', x);
        rect.setAttribute('y', y);
        rect.setAttribute('width',  CELL_SIZE);
        rect.setAttribute('height', CELL_SIZE);
        rect.setAttribute('rx', 3);
        rect.setAttribute('ry', 3);
        rect.setAttribute('fill',    filled  ? color : 'rgba(255,255,255,0.06)');
        rect.setAttribute('opacity', filled  ? '1'   : '1');
        if (filled) {
          rect.style.filter = 'brightness(1)';
          rect.setAttribute('opacity', '0.9');
        }
        if (isToday) {
          rect.setAttribute('stroke', color);
          rect.setAttribute('stroke-width', '1.5');
        }

        // Tooltip
        const title = document.createElementNS(svgNS, 'title');
        title.textContent = `${dateStr}${filled ? ' ✓' : ''}`;
        rect.appendChild(title);

        svg.appendChild(rect);
      }

      cur.setDate(cur.getDate() + 1);
    }
  }

  // ── Month labels ─────────────────────────────────────────────────────
  Object.entries(monthTrack).forEach(([mo, x]) => {
    const t = document.createElementNS(svgNS, 'text');
    t.setAttribute('x', x);
    t.setAttribute('y', 18);
    t.setAttribute('font-size', '9');
    t.setAttribute('fill', '#64748b');
    t.setAttribute('font-family', 'Inter, sans-serif');
    t.textContent = months[parseInt(mo)];
    svg.appendChild(t);
  });

  container.innerHTML = '';
  container.appendChild(svg);

  // ── Helper ───────────────────────────────────────────────────────────
  function formatDate(d) {
    const y  = d.getFullYear();
    const m  = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${dd}`;
  }

})();
