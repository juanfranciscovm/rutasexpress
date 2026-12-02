import { escapeHtml, formatCurrency } from './ui.js';

/**
 * Convierte una lista de puntos {x, y} en una curva SVG suavizada (Catmull-Rom -> Cubic Bezier).
 */
function buildSmoothPath(points) {
  if (points.length === 0) return '';
  if (points.length === 1) return `M ${points[0].x} ${points[0].y}`;

  let path = `M ${points[0].x.toFixed(2)} ${points[0].y.toFixed(2)}`;
  for (let i = 0; i < points.length - 1; i++) {
    const p0 = points[i - 1] || points[i];
    const p1 = points[i];
    const p2 = points[i + 1];
    const p3 = points[i + 2] || p2;

    const cp1x = p1.x + (p2.x - p0.x) / 6;
    const cp1y = p1.y + (p2.y - p0.y) / 6;
    const cp2x = p2.x - (p3.x - p1.x) / 6;
    const cp2y = p2.y - (p3.y - p1.y) / 6;

    path += ` C ${cp1x.toFixed(2)} ${cp1y.toFixed(2)}, ${cp2x.toFixed(2)} ${cp2y.toFixed(2)}, ${p2.x.toFixed(2)} ${p2.y.toFixed(2)}`;
  }
  return path;
}

/**
 * Renderiza gráfico SVG de líneas suavizadas con tooltip interactivo.
 */
export function renderSmoothLineChart(container, { labels, ingresos, reservas }) {
  if (!container) return;

  const width = 420;
  const height = 186;
  const pad = { top: 16, right: 16, bottom: 28, left: 42 };
  const plotW = width - pad.left - pad.right;
  const plotH = height - pad.top - pad.bottom;

  const maxVal = Math.max(10, ...ingresos) * 1.15;
  const xStep = labels.length > 1 ? plotW / (labels.length - 1) : 0;

  const pts = ingresos.map((val, idx) => ({
    x: pad.left + idx * xStep,
    y: pad.top + plotH - (val / maxVal) * plotH,
    val,
    reservas: reservas[idx] ?? 0,
    label: labels[idx],
  }));

  // Normalizar serie de reservas a la misma escala visual para comparativa
  const maxRes = Math.max(1, ...reservas) * 1.2;
  const ptsRes = reservas.map((val, idx) => ({
    x: pad.left + idx * xStep,
    y: pad.top + plotH - (val / maxRes) * (plotH * 0.78),
  }));

  const linePath = buildSmoothPath(pts);
  const resPath = buildSmoothPath(ptsRes);
  const areaPath = `${linePath} L ${pts[pts.length - 1].x.toFixed(2)} ${(pad.top + plotH).toFixed(2)} L ${pts[0].x.toFixed(2)} ${(pad.top + plotH).toFixed(2)} Z`;

  const gridLines = [0, 0.33, 0.66, 1].map((ratio) => {
    const y = pad.top + plotH * (1 - ratio);
    const tickVal = Math.round(maxVal * ratio);
    return `
      <line x1="${pad.left}" y1="${y.toFixed(1)}" x2="${width - pad.right}" y2="${y.toFixed(1)}" stroke="var(--re-border)" stroke-dasharray="3 4" />
      <text x="${pad.left - 8}" y="${(y + 4).toFixed(1)}" text-anchor="end" fill="var(--re-text-muted)" font-size="10" font-weight="600">$${tickVal >= 1000 ? `${(tickVal / 1000).toFixed(1)}k` : tickVal}</text>
    `;
  }).join('');

  const xLabels = pts.map((p) => `
    <text x="${p.x.toFixed(1)}" y="${height - 6}" text-anchor="middle" fill="var(--re-text-muted)" font-size="10.5" font-weight="600">${escapeHtml(p.label)}</text>
  `).join('');

  const dots = pts.map((p, i) => `
    <circle
      class="chart-point"
      cx="${p.x.toFixed(1)}"
      cy="${p.y.toFixed(1)}"
      r="4.5"
      fill="var(--re-surface)"
      stroke="var(--re-azul-ruta)"
      stroke-width="2.5"
      tabindex="0"
      data-idx="${i}"
      aria-label="${escapeHtml(p.label)}: ${formatCurrency(p.val)}, ${p.reservas} reservas"
      style="cursor:pointer"
    />
  `).join('');

  container.innerHTML = `
    <div class="line-chart-wrap">
      <svg class="line-chart-svg" viewBox="0 0 ${width} ${height}" role="img" aria-label="Evolución de ingresos y reservas del período">
        <defs>
          <linearGradient id="reAreaGradient" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="var(--re-azul-ruta)" stop-opacity="0.22" />
            <stop offset="100%" stop-color="var(--re-azul-ruta)" stop-opacity="0.01" />
          </linearGradient>
        </defs>
        ${gridLines}
        <path d="${areaPath}" fill="url(#reAreaGradient)" />
        <path d="${resPath}" fill="none" stroke="var(--re-celeste)" stroke-width="2" stroke-dasharray="5 4" stroke-linecap="round" />
        <path d="${linePath}" fill="none" stroke="var(--re-azul-ruta)" stroke-width="3" stroke-linecap="round" />
        ${xLabels}
        ${dots}
      </svg>
      <div class="chart-tooltip" hidden></div>
    </div>
    <div class="chart-legend-inline">
      <span><span class="legend-swatch" style="background:var(--re-azul-ruta)"></span>Ingresos por boletos</span>
      <span><span class="legend-swatch" style="background:var(--re-celeste)"></span>Volumen de reservas</span>
    </div>
  `;

  const tooltip = container.querySelector('.chart-tooltip');
  const wrap = container.querySelector('.line-chart-wrap');
  const svg = container.querySelector('.line-chart-svg');

  const showTip = (idx, targetEl) => {
    const p = pts[idx];
    if (!p || !tooltip || !wrap || !svg) return;
    const svgRect = svg.getBoundingClientRect();
    const wrapRect = wrap.getBoundingClientRect();
    const ptRect = targetEl.getBoundingClientRect();
    const left = ptRect.left - wrapRect.left + ptRect.width / 2;
    const top = ptRect.top - wrapRect.top;

    tooltip.innerHTML = `${escapeHtml(p.label)}: <strong>${formatCurrency(p.val)}</strong> · ${p.reservas} res.`;
    tooltip.style.left = `${Math.max(48, Math.min(svgRect.width - 48, left))}px`;
    tooltip.style.top = `${top}px`;
    tooltip.hidden = false;
  };

  container.querySelectorAll('.chart-point').forEach((circle) => {
    const idx = Number(circle.dataset.idx);
    circle.addEventListener('mouseenter', () => showTip(idx, circle));
    circle.addEventListener('focus', () => showTip(idx, circle));
    circle.addEventListener('mouseleave', () => { if (tooltip) tooltip.hidden = true; });
    circle.addEventListener('blur', () => { if (tooltip) tooltip.hidden = true; });
  });
}

/**
 * Renderiza gráfico de dona SVG con KPI central y leyenda.
 */
export function renderDonutChart(container, { items, centerValue, centerLabel }) {
  if (!container) return;

  const total = items.reduce((acc, item) => acc + item.count, 0);
  const radius = 56;
  const circumference = 2 * Math.PI * radius;
  let offset = 0;

  const resolveSliceColor = (c) => ((c || '').trim().toUpperCase() === '#22252A' ? 'var(--re-chart-neutral)' : c);

  const segments = total > 0
    ? items
        .filter((item) => item.count > 0)
        .map((item) => {
          const sliceLength = (item.count / total) * circumference;
          const gap = items.filter((i) => i.count > 0).length > 1 ? 3 : 0;
          const visibleLen = Math.max(0, sliceLength - gap);
          const circleHtml = `
            <circle
              cx="75"
              cy="75"
              r="${radius}"
              fill="none"
              stroke="${resolveSliceColor(item.color)}"
              stroke-width="18"
              stroke-dasharray="${visibleLen.toFixed(2)} ${circumference.toFixed(2)}"
              stroke-dashoffset="${(-offset).toFixed(2)}"
            />
          `;
          offset += sliceLength;
          return circleHtml;
        })
        .join('')
    : `<circle cx="75" cy="75" r="${radius}" fill="none" stroke="var(--re-border)" stroke-width="18" />`;

  const legendHtml = items.map((item) => {
    const pct = total > 0 ? Math.round((item.count / total) * 100) : 0;
    return `
      <li class="donut-legend-item">
        <span class="donut-legend-left">
          <span class="legend-swatch" style="background:${resolveSliceColor(item.color)}; margin-right:0; border-radius:50%;"></span>
          <span class="donut-legend-name">${escapeHtml(item.label)}</span>
        </span>
        <span class="donut-legend-val">${item.count} <span style="color:var(--re-text-muted); font-weight:600;">(${pct}%)</span></span>
      </li>
    `;
  }).join('');

  container.innerHTML = `
    <div class="donut-layout">
      <div class="donut-svg-wrap">
        <svg class="donut-svg" viewBox="0 0 150 150" role="img" aria-label="Distribución de ${escapeHtml(centerLabel)}: ${escapeHtml(centerValue)}">
          <circle cx="75" cy="75" r="${radius}" fill="none" stroke="var(--re-surface-subtle)" stroke-width="18" />
          ${segments}
        </svg>
        <div class="donut-center">
          <span class="donut-center-value">${escapeHtml(centerValue)}</span>
          <span class="donut-center-label">${escapeHtml(centerLabel)}</span>
        </div>
      </div>
      <ul class="donut-legend">
        ${legendHtml}
      </ul>
    </div>
  `;
}
