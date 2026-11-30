(() => {
  let currentData = null;

  const ensureModal = () => {
    let el = document.getElementById('re-factura-overlay');
    if (el) return el;

    el = document.createElement('div');
    el.id = 're-factura-overlay';
    el.className = 'fi-overlay';
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-modal', 'true');
    el.setAttribute('aria-label', 'Factura Fiscal Rutas Express');

    el.innerHTML = `
      <div class="fi-printer-wrap">
        <div class="fi-printer-slot">
          <div class="fi-printer-status">
            <span class="fi-printer-led" data-fi-led aria-hidden="true"></span>
            <span data-fi-status>Imprimiendo factura fiscal...</span>
          </div>
          <button type="button" class="fi-close-btn" data-fi-close aria-label="Cerrar factura">&times;</button>
        </div>

        <div class="fi-paper-chute">
          <article class="fi-paper-sheet" data-fi-sheet>
            <div class="fi-head">
              <img class="fi-logo" data-fi-logo src="" alt="Rutas Express">
              <h2 class="fi-company-name" data-fi-company>Rutas Express, C.A.</h2>
              <p class="fi-company-meta" data-fi-company-meta></p>
              <span class="fi-doc-title">FACTURA FISCAL</span>
            </div>

            <div class="fi-grid-2" data-fi-doc-meta></div>

            <p class="fi-section-lbl">Datos del Comprador</p>
            <div class="fi-buyer-box" data-fi-buyer></div>

            <p class="fi-section-lbl">Detalle de Pasajes</p>
            <table class="fi-items-table">
              <thead>
                <tr>
                  <th>Descripción</th>
                  <th class="is-num">Cant.</th>
                  <th class="is-num">P. Unit</th>
                  <th class="is-num">Subtotal</th>
                </tr>
              </thead>
              <tbody data-fi-items></tbody>
            </table>

            <div class="fi-totals" data-fi-totals></div>
            <div class="fi-pay-foot" data-fi-pay-foot></div>
          </article>
        </div>

        <div class="fi-actions">
          <button type="button" class="fi-btn-pdf" data-fi-pdf>Descargar Factura en PDF</button>
          <button type="button" class="fi-btn-close-sec" data-fi-close>Cerrar</button>
        </div>
      </div>
    `;

    document.body.appendChild(el);

    el.querySelectorAll('[data-fi-close]').forEach((btn) => {
      btn.addEventListener('click', () => close());
    });
    el.addEventListener('click', (e) => {
      if (e.target === el) close();
    });
    el.querySelector('[data-fi-pdf]')?.addEventListener('click', downloadPdf);

    return el;
  };

  const close = () => {
    const el = document.getElementById('re-factura-overlay');
    if (!el) return;
    el.classList.remove('is-open', 'is-printing');
    document.body.style.overflow = '';
  };

  const loadImage = (src) =>
    new Promise((resolve) => {
      const img = new Image();
      img.crossOrigin = 'anonymous';
      img.onload = () => resolve(img);
      img.onerror = () => resolve(null);
      img.src = src;
    });

  const downloadPdf = async () => {
    if (!currentData) return;
    const btn = document.querySelector('[data-fi-pdf]');
    if (btn) btn.disabled = true;

    try {
      await document.fonts.ready;
      const { empresa, factura, items } = currentData;
      const logoImg = await loadImage(empresa.logo_url);

      const W = 1200;
      const rowH = 56;
      const H = 1140 + Math.max(1, items.length) * rowH;

      const canvas = document.createElement('canvas');
      canvas.width = W;
      canvas.height = H;
      const ctx = canvas.getContext('2d');

      // Fondo blanco papel fiscal
      ctx.fillStyle = '#FFFFFF';
      ctx.fillRect(0, 0, W, H);

      // Borde zigzag superior e inferior
      ctx.fillStyle = '#E2E8F0';
      for (let x = 0; x < W; x += 24) {
        ctx.beginPath();
        ctx.moveTo(x, 0);
        ctx.lineTo(x + 12, 14);
        ctx.lineTo(x + 24, 0);
        ctx.fill();

        ctx.beginPath();
        ctx.moveTo(x, H);
        ctx.lineTo(x + 12, H - 14);
        ctx.lineTo(x + 24, H);
        ctx.fill();
      }

      const pad = 70;
      let y = 60;

      if (logoImg) {
        const lh = 64;
        const lw = (logoImg.width / Math.max(1, logoImg.height)) * lh;
        ctx.drawImage(logoImg, (W - lw) / 2, y, lw, lh);
        y += lh + 26;
      }

      ctx.textAlign = 'center';
      ctx.fillStyle = '#212429';
      ctx.font = '700 32px Alexandria, sans-serif';
      ctx.fillText(empresa.razon_social, W / 2, y);
      y += 34;

      ctx.fillStyle = '#475569';
      ctx.font = '400 21px Alexandria, sans-serif';
      ctx.fillText(`RIF: ${empresa.rif} · Tel: ${empresa.telefono}`, W / 2, y);
      y += 28;
      ctx.fillText(empresa.domicilio, W / 2, y);
      y += 28;
      ctx.fillText(empresa.correo, W / 2, y);
      y += 38;

      // Pill FACTURA FISCAL
      ctx.fillStyle = '#212429';
      ctx.beginPath();
      ctx.roundRect(W / 2 - 150, y, 300, 44, 22);
      ctx.fill();
      ctx.fillStyle = '#FFFFFF';
      ctx.font = '700 22px Alexandria, sans-serif';
      ctx.fillText('FACTURA FISCAL', W / 2, y + 30);
      y += 74;

      const drawDash = (yy) => {
        ctx.save();
        ctx.setLineDash([10, 8]);
        ctx.strokeStyle = '#CBD5E1';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(pad, yy);
        ctx.lineTo(W - pad, yy);
        ctx.stroke();
        ctx.restore();
      };

      drawDash(y);
      y += 36;

      ctx.textAlign = 'left';
      ctx.fillStyle = '#0F172A';
      ctx.font = '700 22px Alexandria, sans-serif';
      ctx.fillText(`N° Factura: ${factura.numero_factura}`, pad, y);
      ctx.textAlign = 'right';
      ctx.fillText(`N° Control: ${factura.numero_control}`, W - pad, y);
      y += 32;

      ctx.textAlign = 'left';
      ctx.font = '400 21px Alexandria, sans-serif';
      ctx.fillText(`Fecha Emisión: ${factura.fecha_emision}`, pad, y);
      ctx.textAlign = 'right';
      ctx.fillText(`Reserva: ${factura.codigo_orden}`, W - pad, y);
      y += 28;

      drawDash(y);
      y += 36;

      // Comprador
      ctx.textAlign = 'left';
      ctx.fillStyle = '#1877BE';
      ctx.font = '700 20px Alexandria, sans-serif';
      ctx.fillText('DATOS DEL COMPRADOR', pad, y);
      y += 32;

      ctx.fillStyle = '#1E293B';
      ctx.font = '600 22px Alexandria, sans-serif';
      ctx.fillText(`Nombre / Razón Social: ${factura.nombre_cliente}`, pad, y);
      y += 30;
      ctx.fillText(`Cédula / RIF: ${factura.cedula_rif}`, pad, y);
      y += 30;
      ctx.font = '400 21px Alexandria, sans-serif';
      ctx.fillText(`Correo: ${factura.correo_cliente}${factura.telefono ? ' · Tel: ' + factura.telefono : ''}`, pad, y);
      y += 28;

      drawDash(y);
      y += 36;

      // Tabla detalle
      ctx.fillStyle = '#475569';
      ctx.font = '700 19px Alexandria, sans-serif';
      ctx.fillText('DESCRIPCIÓN', pad, y);
      ctx.textAlign = 'right';
      ctx.fillText('CANT.', W - pad - 240, y);
      ctx.fillText('P. UNIT', W - pad - 120, y);
      ctx.fillText('SUBTOTAL', W - pad, y);
      y += 22;

      ctx.strokeStyle = '#CBD5E1';
      ctx.beginPath();
      ctx.moveTo(pad, y);
      ctx.lineTo(W - pad, y);
      ctx.stroke();
      y += 30;

      items.forEach((it) => {
        ctx.textAlign = 'left';
        ctx.fillStyle = '#0F172A';
        ctx.font = '600 20px Alexandria, sans-serif';
        ctx.fillText(String(it.descripcion).slice(0, 52), pad, y);

        ctx.textAlign = 'right';
        ctx.fillText(String(it.cantidad), W - pad - 240, y);
        ctx.fillText(`$${Number(it.precio_unitario).toFixed(2)}`, W - pad - 120, y);
        ctx.fillText(`$${Number(it.subtotal).toFixed(2)}`, W - pad, y);
        y += rowH;
      });

      drawDash(y);
      y += 38;

      const drawTotalRow = (lbl, val, grand = false) => {
        ctx.textAlign = 'left';
        ctx.fillStyle = grand ? '#212429' : '#475569';
        ctx.font = grand ? '700 28px Alexandria, sans-serif' : '600 21px Alexandria, sans-serif';
        ctx.fillText(lbl, pad, y);
        ctx.textAlign = 'right';
        ctx.fillText(val, W - pad, y);
        y += grand ? 42 : 32;
      };

      drawTotalRow('Subtotal:', `$${Number(factura.subtotal).toFixed(2)} USD`);
      drawTotalRow('Monto Exento (Transporte Terrestre):', `$${Number(factura.exento).toFixed(2)} USD`);
      drawTotalRow('IVA (0%):', `$${Number(factura.iva).toFixed(2)} USD`);
      drawTotalRow('TOTAL PAGADO:', `$${Number(factura.total).toFixed(2)} USD`, true);

      drawDash(y);
      y += 36;

      ctx.textAlign = 'center';
      ctx.fillStyle = '#475569';
      ctx.font = '600 20px Alexandria, sans-serif';
      ctx.fillText(`Método de pago: ${factura.metodo_pago} · Ref: ${factura.referencia}`, W / 2, y);
      y += 30;
      ctx.font = '400 18px Alexandria, sans-serif';
      ctx.fillText('Documento emitido electrónicamente por Rutas Express, C.A.', W / 2, y);

      if (window.jspdf && window.jspdf.jsPDF) {
        const { jsPDF } = window.jspdf;
        const pdfW = 148;
        const pdfH = Math.round((H / W) * pdfW);
        const pdf = new jsPDF({ orientation: 'portrait', unit: 'mm', format: [pdfW, pdfH] });
        pdf.addImage(canvas.toDataURL('image/png', 1.0), 'PNG', 0, 0, pdfW, pdfH);
        pdf.save(`RutasExpress-Factura-${factura.numero_factura}.pdf`);
      } else {
        const a = document.createElement('a');
        a.href = canvas.toDataURL('image/png', 1.0);
        a.download = `RutasExpress-Factura-${factura.numero_factura}.png`;
        a.click();
      }
    } finally {
      if (btn) btn.disabled = false;
    }
  };

  window.RutasExpressFactura = {
    async open(codigoOrden) {
      const overlay = ensureModal();
      const led = overlay.querySelector('[data-fi-led]');
      const status = overlay.querySelector('[data-fi-status]');

      led?.classList.remove('is-done');
      if (status) status.textContent = 'Imprimiendo factura fiscal...';
      overlay.classList.remove('is-printing');
      overlay.classList.add('is-open');
      document.body.style.overflow = 'hidden';

      try {
        const res = await fetch(`api/factura_datos.php?codigo=${encodeURIComponent(codigoOrden)}&_t=${Date.now()}`, {
          headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        if (!res.ok || !data?.ok) {
          if (status) status.textContent = data?.message || 'No se pudo cargar la factura fiscal.';
          return;
        }
        currentData = data;
        const { empresa, factura, items } = data;

        const logo = overlay.querySelector('[data-fi-logo]');
        if (logo) logo.src = empresa.logo_url;
        overlay.querySelector('[data-fi-company]').textContent = empresa.razon_social;
        overlay.querySelector('[data-fi-company-meta]').innerHTML =
          `RIF: <strong>${empresa.rif}</strong> · Tel: ${empresa.telefono}<br>${empresa.domicilio}<br>${empresa.correo}`;

        overlay.querySelector('[data-fi-doc-meta]').innerHTML = `
          <div><span>N° Factura:</span><br><strong>${factura.numero_factura}</strong></div>
          <div><span>N° Control:</span><br><strong>${factura.numero_control}</strong></div>
          <div><span>Fecha Emisión:</span><br><strong>${factura.fecha_emision}</strong></div>
          <div><span>Reserva:</span><br><strong>${factura.codigo_orden}</strong></div>
        `;

        overlay.querySelector('[data-fi-buyer]').innerHTML = `
          <div><strong>Nombre / Razón Social:</strong> ${factura.nombre_cliente}</div>
          <div><strong>Cédula / RIF:</strong> ${factura.cedula_rif}</div>
          <div><strong>Correo:</strong> ${factura.correo_cliente}${factura.telefono ? ` · <strong>Tel:</strong> ${factura.telefono}` : ''}</div>
        `;

        const tbody = overlay.querySelector('[data-fi-items]');
        tbody.innerHTML = items.map((it) => `
          <tr>
            <td>${it.descripcion}<br><small style="color:#64748B;">Viaje: ${it.fecha_viaje} · ${it.unidad}</small></td>
            <td class="is-num">${it.cantidad}</td>
            <td class="is-num">$${Number(it.precio_unitario).toFixed(2)}</td>
            <td class="is-num">$${Number(it.subtotal).toFixed(2)}</td>
          </tr>
        `).join('');

        overlay.querySelector('[data-fi-totals]').innerHTML = `
          <div class="fi-total-row"><span>Subtotal</span><span>$${Number(factura.subtotal).toFixed(2)} USD</span></div>
          <div class="fi-total-row"><span>Exento (Transporte Terrestre)</span><span>$${Number(factura.exento).toFixed(2)} USD</span></div>
          <div class="fi-total-row"><span>IVA (0%)</span><span>$${Number(factura.iva).toFixed(2)} USD</span></div>
          <div class="fi-total-row is-grand"><span>TOTAL PAGADO</span><span>$${Number(factura.total).toFixed(2)} USD</span></div>
        `;

        overlay.querySelector('[data-fi-pay-foot]').innerHTML = `
          Método de pago: <strong>${factura.metodo_pago}</strong> · Ref: <strong>${factura.referencia}</strong><br>
          Emitida electrónicamente por Rutas Express, C.A.
        `;

        requestAnimationFrame(() => {
          overlay.classList.add('is-printing');
          setTimeout(() => {
            led?.classList.add('is-done');
            if (status) status.textContent = 'Factura emitida';
          }, 1150);
        });
      } catch (e) {
        if (status) status.textContent = 'Error de conexión al cargar la factura.';
      }
    },

    initInline(data) {
      if (!data || !data.factura) return;
      currentData = data;
      const section = document.getElementById('re-factura-inline');
      if (!section) return;

      const led = section.querySelector('[data-fi-led]');
      const status = section.querySelector('[data-fi-status]');
      const pdfBtn = section.querySelector('[data-fi-inline-pdf]');

      pdfBtn?.addEventListener('click', downloadPdf);

      const triggerPrint = () => {
        if (section.classList.contains('is-printing')) return;
        section.classList.add('is-printing');
        setTimeout(() => {
          led?.classList.add('is-done');
          if (status) status.textContent = 'Factura emitida';
        }, 1150);
      };

      const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (reduced || !('IntersectionObserver' in window)) {
        triggerPrint();
        return;
      }

      const io = new IntersectionObserver(
        (entries) => {
          if (entries.some((e) => e.isIntersecting)) {
            triggerPrint();
            io.disconnect();
          }
        },
        { threshold: 0.15 }
      );
      io.observe(section);
    },
  };
})();
