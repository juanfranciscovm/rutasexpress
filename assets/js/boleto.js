(() => {
  const dataEl = document.getElementById('re-boleto-data');
  if (!dataEl) return;

  let payload;
  try {
    payload = JSON.parse(dataEl.textContent || '{}');
  } catch (e) {
    return;
  }

  const tickets = Array.isArray(payload.tickets) ? payload.tickets : [];
  if (tickets.length === 0) return;

  let activeIndex = Math.max(0, Math.min(tickets.length - 1, Number(payload.initialIndex || 0)));

  // DOM refs
  const tabs = Array.from(document.querySelectorAll('[data-ticket-tab]'));
  const badgeEl = document.querySelector('[data-tk-badge]');
  const origCodeEl = document.querySelector('[data-tk-orig-code]');
  const origNameEl = document.querySelector('[data-tk-orig-name]');
  const origTermEl = document.querySelector('[data-tk-orig-term]');
  const destCodeEl = document.querySelector('[data-tk-dest-code]');
  const destNameEl = document.querySelector('[data-tk-dest-name]');
  const destTermEl = document.querySelector('[data-tk-dest-term]');
  const routeMetaEl = document.querySelector('[data-tk-route-meta]');
  const passengerEl = document.querySelector('[data-tk-passenger]');
  const datetimeEl = document.querySelector('[data-tk-datetime]');
  const seatFloorEl = document.querySelector('[data-tk-seat-floor]');
  const unitEl = document.querySelector('[data-tk-unit]');
  const locatorEl = document.querySelector('[data-tk-locator]');
  const totalEl = document.querySelector('[data-tk-total]');

  const qrCanvas = document.querySelector('[data-qr-canvas]');
  const barcodeCanvas = document.querySelector('[data-barcode-canvas]');

  const btnPdf = document.querySelector('[data-action-pdf]');
  const btnPng = document.querySelector('[data-action-png]');
  const btnShare = document.querySelector('[data-action-share]');

  const shareModal = document.getElementById('re-share-modal');
  const sharePreviewImg = shareModal?.querySelector('[data-share-preview]');
  const shareCopyBtn = shareModal?.querySelector('[data-share-copy]');
  const shareDownloadBtn = shareModal?.querySelector('[data-share-download]');
  const shareCloseBtns = Array.from(shareModal?.querySelectorAll('[data-share-close]') || []);
  const shareFeedback = shareModal?.querySelector('[data-share-feedback]');

  // ==========================================================================
  // Codificador Real Code-128B (ASCII 32-126)
  // ==========================================================================
  const CODE128_PATTERNS = [
    '212222','222122','222221','121223','121322','131222','122213','122312','132212','221213',
    '221312','231212','112232','122132','122231','113222','123122','123221','223211','221132',
    '221231','213212','223112','312131','311222','321122','321221','312212','322112','322211',
    '212123','212321','232121','111323','131123','131321','112313','132113','132311','211313',
    '231113','231311','112133','112331','132131','113123','113321','133121','313121','211331',
    '231131','213113','213311','213131','311123','311321','331121','312113','312311','332111',
    '314111','221411','431111','111224','111422','121124','121421','141122','141221','112214',
    '112412','122114','122411','142112','142211','241211','221114','413111','241112','134111',
    '111242','121142','121241','114212','124112','124211','411212','421112','421211','212141',
    '214121','412121','111143','111341','131141','114113','114311','411113','411311','113141',
    '114131','311141','411131','211412','211214','211232','2331112'
  ];

  const encodeCode128B = (text) => {
    const clean = String(text || 'RE-0000').replace(/[^\x20-\x7E]/g, '-');
    const codes = [104]; // Start B
    let checksum = 104;
    for (let i = 0; i < clean.length; i++) {
      const val = clean.charCodeAt(i) - 32;
      codes.push(val);
      checksum += val * (i + 1);
    }
    codes.push(checksum % 103);
    codes.push(106); // Stop
    return codes.map((c) => CODE128_PATTERNS[c] || '212222').join('');
  };

  const drawCode128OnCtx = (ctx, text, x, y, width, height) => {
    const widthsStr = encodeCode128B(text);
    let totalModules = 0;
    for (let i = 0; i < widthsStr.length; i++) {
      totalModules += Number(widthsStr[i]);
    }
    const quietModules = 10;
    const modW = width / (totalModules + quietModules * 2);
    let curX = x + quietModules * modW;

    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(x, y, width, height);
    ctx.fillStyle = '#111827';

    for (let i = 0; i < widthsStr.length; i++) {
      const w = Number(widthsStr[i]) * modW;
      if (i % 2 === 0) {
        ctx.fillRect(curX, y, Math.ceil(w), height);
      }
      curX += w;
    }
  };

  // ==========================================================================
  // Generador Real de QR (qrcode-generator)
  // ==========================================================================
  const createQrMatrix = (urlText) => {
    if (typeof window.qrcode !== 'function') return null;
    const qr = window.qrcode(0, 'M');
    qr.addData(urlText);
    qr.make();
    return qr;
  };

  const drawQrOnCtx = (ctx, urlText, x, y, size, quietPx = 12) => {
    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(x, y, size, size);

    const qr = createQrMatrix(urlText);
    if (!qr) return;

    const count = qr.getModuleCount();
    const inner = size - quietPx * 2;
    const cell = inner / count;

    ctx.fillStyle = '#111827';
    for (let r = 0; r < count; r++) {
      for (let c = 0; c < count; c++) {
        if (qr.isDark(r, c)) {
          ctx.fillRect(
            x + quietPx + c * cell,
            y + quietPx + r * cell,
            Math.ceil(cell),
            Math.ceil(cell)
          );
        }
      }
    }
  };

  // ==========================================================================
  // Actualización del DOM al cambiar boleto
  // ==========================================================================
  const getActiveTicket = () => tickets[activeIndex] || tickets[0];

  const renderDomTicket = () => {
    const tk = getActiveTicket();
    if (!tk) return;

    tabs.forEach((t, idx) => {
      const active = idx === activeIndex;
      t.classList.toggle('is-active', active);
      t.setAttribute('aria-selected', String(active));
    });

    if (badgeEl) {
      badgeEl.textContent = tk.clase;
      badgeEl.classList.toggle('is-vip', tk.clase === 'VIP');
    }
    if (origCodeEl) origCodeEl.textContent = tk.origen_code;
    if (origNameEl) origNameEl.textContent = tk.origen;
    if (origTermEl) origTermEl.textContent = tk.origen_terminal;
    if (destCodeEl) destCodeEl.textContent = tk.destino_code;
    if (destNameEl) destNameEl.textContent = tk.destino;
    if (destTermEl) destTermEl.textContent = tk.destino_terminal;
    if (routeMetaEl) routeMetaEl.textContent = `${tk.duracion} · ${tk.salida} → ${tk.llegada}`;

    if (passengerEl) passengerEl.textContent = tk.pasajero;
    if (datetimeEl) datetimeEl.textContent = `${tk.fecha} · ${tk.salida}`;
    if (seatFloorEl) seatFloorEl.textContent = `Asiento ${tk.asiento} · Piso ${tk.piso}`;
    if (unitEl) unitEl.textContent = tk.unidad;
    if (locatorEl) locatorEl.textContent = tk.localizador;
    if (totalEl) totalEl.innerHTML = `$${Number(tk.precio).toFixed(2)} <span>USD</span>`;

    if (qrCanvas) {
      const ctx = qrCanvas.getContext('2d');
      drawQrOnCtx(ctx, tk.qr_url, 0, 0, qrCanvas.width, 10);
    }
    if (barcodeCanvas) {
      const ctx = barcodeCanvas.getContext('2d');
      drawCode128OnCtx(ctx, tk.localizador, 0, 0, barcodeCanvas.width, barcodeCanvas.height);
    }

    // Actualiza parámetro ?asiento= en URL sin recargar
    try {
      const url = new URL(window.location.href);
      url.searchParams.set('asiento', String(tk.asiento));
      window.history.replaceState({}, '', url.toString());
    } catch (e) {}
  };

  tabs.forEach((btn, idx) => {
    btn.addEventListener('click', () => {
      activeIndex = idx;
      renderDomTicket();
    });
  });

  // ==========================================================================
  // Renderizador Alta Resolución 2400×920 px (para PNG, PDF y Compartir)
  // ==========================================================================
  const loadImage = (src) =>
    new Promise((resolve) => {
      const img = new Image();
      img.crossOrigin = 'anonymous';
      img.onload = () => resolve(img);
      img.onerror = () => resolve(null);
      img.src = src;
    });

  const renderHighResTicketCanvas = async () => {
    await document.fonts.ready;

    const tk = getActiveTicket();
    const isPageDark = document.documentElement.getAttribute('data-theme') === 'dark';
    // Tema invertido automático del boleto
    const ticketIsLight = isPageDark;

    const bgColor = ticketIsLight ? '#FFFFFF' : '#212429';
    const textColor = ticketIsLight ? '#212429' : '#F8FAFC';
    const mutedColor = ticketIsLight ? '#64748B' : '#94A3B8';
    const borderColor = ticketIsLight ? '#E2E8F0' : '#333942';
    const notchColor = ticketIsLight ? '#181B20' : '#F8FAFC';
    const accentCyan = ticketIsLight ? '#1877BE' : '#19B5D8';
    const logoSrc = ticketIsLight ? payload.logoColor : payload.logoWhite;

    const logoImg = await loadImage(logoSrc);

    const W = 2400;
    const H = 920;
    const canvas = document.createElement('canvas');
    canvas.width = W;
    canvas.height = H;
    const ctx = canvas.getContext('2d');

    // Fondo exterior limpio
    ctx.fillStyle = notchColor;
    ctx.fillRect(0, 0, W, H);

    // Tarjeta del boleto con esquinas redondeadas
    const pad = 36;
    const cw = W - pad * 2;
    const ch = H - pad * 2;
    const splitX = pad + Math.round(cw * 0.67);

    ctx.save();
    ctx.beginPath();
    ctx.roundRect(pad, pad, cw, ch, 44);
    ctx.fillStyle = bgColor;
    ctx.fill();
    ctx.lineWidth = 3;
    ctx.strokeStyle = borderColor;
    ctx.stroke();
    ctx.clip();

    // Línea punteada vertical del troquel
    ctx.save();
    ctx.beginPath();
    ctx.setLineDash([16, 14]);
    ctx.moveTo(splitX, pad + 32);
    ctx.lineTo(splitX, pad + ch - 32);
    ctx.lineWidth = 4;
    ctx.strokeStyle = ticketIsLight ? 'rgba(33,36,41,0.22)' : 'rgba(255,255,255,0.24)';
    ctx.stroke();
    ctx.restore();

    // --- ZONA IZQUIERDA ---
    const leftX = pad + 72;
    const rightLimitX = splitX - 72;

    // Logo oficial
    if (logoImg) {
      const targetH = 74;
      const ratio = logoImg.width / Math.max(1, logoImg.height);
      ctx.drawImage(logoImg, leftX, pad + 56, targetH * ratio, targetH);
    } else {
      ctx.fillStyle = textColor;
      ctx.font = '700 44px Alexandria, sans-serif';
      ctx.fillText('RUTAS EXPRESS', leftX, pad + 108);
    }

    // Badge de clase
    const isVip = tk.clase === 'VIP';
    const badgeW = isVip ? 160 : 210;
    const badgeH = 54;
    const badgeX = rightLimitX - badgeW;
    const badgeY = pad + 64;
    ctx.fillStyle = isVip ? '#EC732B' : '#1877BE';
    ctx.beginPath();
    ctx.roundRect(badgeX, badgeY, badgeW, badgeH, 27);
    ctx.fill();
    ctx.fillStyle = '#FFFFFF';
    ctx.font = '700 24px Alexandria, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(tk.clase.toUpperCase(), badgeX + badgeW / 2, badgeY + badgeH / 2 + 1);

    // Bloque central de ruta
    const routeY = pad + 290;
    ctx.textAlign = 'left';
    ctx.textBaseline = 'alphabetic';
    ctx.fillStyle = textColor;
    ctx.font = '700 92px Alexandria, sans-serif';
    ctx.fillText(tk.origen_code, leftX, routeY);
    ctx.font = '600 32px Alexandria, sans-serif';
    ctx.fillText(tk.origen, leftX, routeY + 48);
    ctx.fillStyle = mutedColor;
    ctx.font = '400 24px Alexandria, sans-serif';
    ctx.fillText(tk.origen_terminal, leftX, routeY + 84);

    ctx.textAlign = 'right';
    ctx.fillStyle = textColor;
    ctx.font = '700 92px Alexandria, sans-serif';
    ctx.fillText(tk.destino_code, rightLimitX, routeY);
    ctx.font = '600 32px Alexandria, sans-serif';
    ctx.fillText(tk.destino, rightLimitX, routeY + 48);
    ctx.fillStyle = mutedColor;
    ctx.font = '400 24px Alexandria, sans-serif';
    ctx.fillText(tk.destino_terminal, rightLimitX, routeY + 84);

    // Línea de trayectoria horizontal + círculo bus
    const lineStartX = leftX + 275;
    const lineEndX = rightLimitX - 275;
    const lineY = routeY - 30;
    const grad = ctx.createLinearGradient(lineStartX, lineY, lineEndX, lineY);
    grad.addColorStop(0, '#1877BE');
    grad.addColorStop(1, '#19B5D8');
    ctx.strokeStyle = grad;
    ctx.lineWidth = 5;
    ctx.beginPath();
    ctx.moveTo(lineStartX, lineY);
    ctx.lineTo(lineEndX, lineY);
    ctx.stroke();

    const midX = (lineStartX + lineEndX) / 2;
    ctx.fillStyle = '#1877BE';
    ctx.beginPath();
    ctx.arc(midX, lineY, 34, 0, Math.PI * 2);
    ctx.fill();
    ctx.fillStyle = '#FFFFFF';
    ctx.font = '700 22px Alexandria, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText('BUS', midX, lineY + 1);

    ctx.fillStyle = accentCyan;
    ctx.font = '600 26px Alexandria, sans-serif';
    ctx.fillText(`${tk.duracion} · ${tk.salida} → ${tk.llegada}`, midX, lineY + 68);

    // Divisor horizontal inferior + 4 columnas
    const metaTopY = pad + ch - 210;
    ctx.strokeStyle = borderColor;
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.moveTo(leftX, metaTopY);
    ctx.lineTo(rightLimitX, metaTopY);
    ctx.stroke();

    const cols = [
      ['PASAJERO', tk.pasajero],
      ['FECHA Y HORA', `${tk.fecha} · ${tk.salida}`],
      ['ASIENTO / PISO', `Asiento ${tk.asiento} · Piso ${tk.piso}`],
      ['UNIDAD / ESTADO', `${tk.unidad} · Confirmado`],
    ];
    const colW = (rightLimitX - leftX) / 4;
    ctx.textAlign = 'left';
    ctx.textBaseline = 'alphabetic';
    cols.forEach(([lbl, val], idx) => {
      const cx = leftX + idx * colW;
      ctx.fillStyle = mutedColor;
      ctx.font = '600 21px Alexandria, sans-serif';
      ctx.fillText(lbl, cx, metaTopY + 56);
      ctx.fillStyle = idx === 3 ? '#22C55E' : textColor;
      ctx.font = '700 27px Alexandria, sans-serif';
      ctx.fillText(String(val).slice(0, 26), cx, metaTopY + 104);
    });

    // --- ZONA DERECHA (Talón de Abordo) ---
    const stubCenterX = splitX + (pad + cw - splitX) / 2;
    ctx.textAlign = 'center';
    ctx.fillStyle = mutedColor;
    ctx.font = '700 22px Alexandria, sans-serif';
    ctx.fillText('BOLETO DE ABORDO', stubCenterX, pad + 84);

    // Recuadro blanco para QR real con quiet zone
    const qrBoxSize = 310;
    const qrX = stubCenterX - qrBoxSize / 2;
    const qrY = pad + 122;
    ctx.fillStyle = '#FFFFFF';
    ctx.beginPath();
    ctx.roundRect(qrX - 10, qrY - 10, qrBoxSize + 20, qrBoxSize + 20, 22);
    ctx.fill();
    ctx.strokeStyle = '#E2E8F0';
    ctx.lineWidth = 2;
    ctx.stroke();
    drawQrOnCtx(ctx, tk.qr_url, qrX, qrY, qrBoxSize, 22);

    // Localizador
    ctx.fillStyle = textColor;
    ctx.font = '700 30px Alexandria, sans-serif';
    ctx.fillText(tk.localizador, stubCenterX, qrY + qrBoxSize + 72);

    // Código de barras horizontal Code-128
    const bcW = 440;
    const bcH = 88;
    const bcX = stubCenterX - bcW / 2;
    const bcY = qrY + qrBoxSize + 98;
    ctx.fillStyle = '#FFFFFF';
    ctx.beginPath();
    ctx.roundRect(bcX - 16, bcY - 12, bcW + 32, bcH + 24, 14);
    ctx.fill();
    drawCode128OnCtx(ctx, tk.localizador, bcX, bcY, bcW, bcH);

    // Total pagado
    ctx.fillStyle = accentCyan;
    ctx.font = '700 42px Alexandria, sans-serif';
    ctx.fillText(`$${Number(tk.precio).toFixed(2)} USD`, stubCenterX, pad + ch - 58);

    ctx.restore();

    // Muescas semicirculares reales arriba y abajo
    ctx.fillStyle = notchColor;
    ctx.beginPath();
    ctx.arc(splitX, pad, 28, 0, Math.PI * 2);
    ctx.fill();
    ctx.beginPath();
    ctx.arc(splitX, pad + ch, 28, 0, Math.PI * 2);
    ctx.fill();

    return canvas;
  };

  const getFileBaseName = () => {
    const tk = getActiveTicket();
    return `RutasExpress-Boleto-${tk.codigo_orden}-${tk.asiento}`;
  };

  // 1. Imprimir / Guardar PDF
  btnPdf?.addEventListener('click', async () => {
    btnPdf.disabled = true;
    try {
      const canvas = await renderHighResTicketCanvas();
      const imgData = canvas.toDataURL('image/png', 1.0);
      if (window.jspdf && window.jspdf.jsPDF) {
        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF({
          orientation: 'landscape',
          unit: 'mm',
          format: [240, 92],
        });
        pdf.addImage(imgData, 'PNG', 0, 0, 240, 92);
        pdf.save(`${getFileBaseName()}.pdf`);
      } else {
        window.print();
      }
    } finally {
      btnPdf.disabled = false;
    }
  });

  // 2. Descargar Imagen PNG
  btnPng?.addEventListener('click', async () => {
    btnPng.disabled = true;
    try {
      const canvas = await renderHighResTicketCanvas();
      const url = canvas.toDataURL('image/png', 1.0);
      const a = document.createElement('a');
      a.href = url;
      a.download = `${getFileBaseName()}.png`;
      document.body.appendChild(a);
      a.click();
      a.remove();
    } finally {
      btnPng.disabled = false;
    }
  });

  // 3. Compartir PNG vía Web Share API o respaldo de escritorio
  let lastShareBlob = null;
  let lastShareUrl = null;

  btnShare?.addEventListener('click', async () => {
    btnShare.disabled = true;
    try {
      const canvas = await renderHighResTicketCanvas();
      const blob = await new Promise((res) => canvas.toBlob(res, 'image/png', 1.0));
      if (!blob) return;

      const fileName = `${getFileBaseName()}.png`;
      const file = new File([blob], fileName, { type: 'image/png' });
      const tk = getActiveTicket();

      if (navigator.share && navigator.canShare && navigator.canShare({ files: [file] })) {
        try {
          await navigator.share({
            title: `Boleto Rutas Express · ${tk.origen} → ${tk.destino}`,
            text: `Mi boleto digital (${tk.localizador}) · Asiento ${tk.asiento}`,
            files: [file],
          });
          return;
        } catch (err) {
          if (err && err.name === 'AbortError') return;
        }
      }

      // Respaldo limpio para escritorio
      lastShareBlob = blob;
      if (lastShareUrl) URL.revokeObjectURL(lastShareUrl);
      lastShareUrl = URL.createObjectURL(blob);
      if (sharePreviewImg) sharePreviewImg.src = lastShareUrl;
      if (shareFeedback) shareFeedback.textContent = '';
      shareModal?.classList.add('is-open');
      shareModal?.setAttribute('aria-hidden', 'false');
    } finally {
      btnShare.disabled = false;
    }
  });

  shareCopyBtn?.addEventListener('click', async () => {
    if (!lastShareBlob) return;
    try {
      await navigator.clipboard.write([new ClipboardItem({ 'image/png': lastShareBlob })]);
      if (shareFeedback) shareFeedback.textContent = '✓ Imagen copiada al portapapeles.';
    } catch (e) {
      if (shareFeedback) shareFeedback.textContent = 'Tu navegador no permite copiar imágenes; usa Descargar PNG.';
    }
  });

  shareDownloadBtn?.addEventListener('click', () => {
    if (!lastShareUrl) return;
    const a = document.createElement('a');
    a.href = lastShareUrl;
    a.download = `${getFileBaseName()}.png`;
    document.body.appendChild(a);
    a.click();
    a.remove();
  });

  shareCloseBtns.forEach((b) =>
    b.addEventListener('click', () => {
      shareModal?.classList.remove('is-open');
      shareModal?.setAttribute('aria-hidden', 'true');
    })
  );

  // Inicializar
  renderDomTicket();
})();
