(() => {
  const root = document.getElementById('re-carrito-app');
  if (!root) return;

  const dataEl = document.getElementById('re-carrito-data');
  let stateData = { orders: [] };
  try {
    stateData = JSON.parse(dataEl?.textContent || '{}');
  } catch (e) {}

  let orders = Array.isArray(stateData.orders) ? stateData.orders : [];
  let savedDoc = stateData.savedDoc || null;
  let paypalRendered = false;

  const docSavedBox = root.querySelector('[data-doc-saved-box]');
  const docSavedLabel = root.querySelector('[data-doc-saved-label]');
  const docViewLink = root.querySelector('[data-doc-view-link]');
  const docTipoInput = root.querySelector('[data-doc-tipo]');
  const docNumInput = root.querySelector('[data-doc-numero]');
  const docFileInput = root.querySelector('[data-doc-archivo]');
  const docUploadBtn = root.querySelector('[data-doc-upload-btn]');
  const docFeedback = root.querySelector('[data-doc-feedback]');

  const stepPills = Array.from(root.querySelectorAll('[data-step-pill]'));
  const stepPanels = Array.from(root.querySelectorAll('[data-step-panel]'));
  const errorBox = root.querySelector('[data-cart-error]');

  const inputNombre = root.querySelector('[data-bill="nombre"]');
  const inputCedula = root.querySelector('[data-bill="cedula"]');
  const inputCorreo = root.querySelector('[data-bill="correo"]');
  const inputTel = root.querySelector('[data-bill="telefono"]');

  const summaryCountEl = root.querySelector('[data-sum-count]');
  const summarySubEl = root.querySelector('[data-sum-subtotal]');
  const summaryTotalEl = root.querySelector('[data-sum-total]');

  const reviewDetailsEl = root.querySelector('[data-review-details]');
  const reviewCountEl = root.querySelector('[data-review-count]');
  const reviewTotalEl = root.querySelector('[data-review-total]');
  const paypalContainer = root.querySelector('[data-paypal-container]');

  const resultBox = root.querySelector('[data-step3-result]');

  const setError = (msg) => {
    if (!errorBox) return;
    errorBox.textContent = msg || '';
    errorBox.hidden = !msg;
  };

  const setStep = (step) => {
    setError('');
    stepPills.forEach((pill) => {
      const s = Number(pill.dataset.stepPill);
      pill.classList.toggle('is-active', s === step);
      pill.classList.toggle('is-done', s < step);
    });
    stepPanels.forEach((panel) => {
      panel.hidden = Number(panel.dataset.stepPanel) !== step;
    });
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  const getTotals = () => {
    let total = 0;
    let seats = 0;
    orders.forEach((o) => {
      total += Number(o.precio_total || 0);
      seats += Number(o.cantidad_asientos || (o.asientos ? o.asientos.length : 0));
    });
    return { total, seats };
  };

  const updateSummaryUI = () => {
    const { total, seats } = getTotals();
    if (summaryCountEl) summaryCountEl.textContent = `${seats} boleto${seats !== 1 ? 's' : ''}`;
    if (summarySubEl) summarySubEl.textContent = `$${total.toFixed(2)} USD`;
    if (summaryTotalEl) summaryTotalEl.textContent = `$${total.toFixed(2)} USD`;
    if (reviewCountEl) reviewCountEl.textContent = `${seats} boleto${seats !== 1 ? 's' : ''}`;
    if (reviewTotalEl) reviewTotalEl.textContent = `$${total.toFixed(2)} USD`;
  };

  const getBillingPayload = () => ({
    nombre: (inputNombre?.value || '').trim(),
    cedula: (inputCedula?.value || '').trim(),
    correo: (inputCorreo?.value || '').trim(),
    telefono: (inputTel?.value || '').trim(),
    documento_id: savedDoc ? Number(savedDoc.id) : 0,
  });

  const uploadIdentityDocument = async () => {
    const file = docFileInput?.files?.[0];
    const tipo = (docTipoInput?.value || '').trim();
    const num = (docNumInput?.value || '').trim();
    if (!file) {
      if (docFeedback) {
        docFeedback.style.color = '#EF4444';
        docFeedback.textContent = 'Selecciona una imagen (JPG/PNG/WebP) o PDF primero.';
      }
      return false;
    }
    if (num.length < 5) {
      if (docFeedback) {
        docFeedback.style.color = '#EF4444';
        docFeedback.textContent = 'Ingresa un número de documento válido.';
      }
      return false;
    }

    const fd = new FormData();
    fd.append('tipo_documento', tipo);
    fd.append('numero_documento', num);
    fd.append('documento_archivo', file);

    if (docUploadBtn) docUploadBtn.disabled = true;
    if (docFeedback) {
      docFeedback.style.color = 'var(--muted)';
      docFeedback.textContent = 'Subiendo documento...';
    }

    try {
      const res = await fetch('api/documento_identidad.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (!res.ok || !data?.ok || !data?.documento) {
        if (docFeedback) {
          docFeedback.style.color = '#EF4444';
          docFeedback.textContent = data?.message || 'No se pudo subir el documento.';
        }
        return false;
      }
      savedDoc = data.documento;
      if (docSavedBox) docSavedBox.hidden = false;
      if (docSavedLabel) docSavedLabel.textContent = `${savedDoc.tipo_documento} · ${savedDoc.numero_documento}`;
      if (docViewLink) docViewLink.href = `api/ver_documento.php?id=${savedDoc.id}`;
      if (docFeedback) {
        docFeedback.style.color = '#16A34A';
        docFeedback.textContent = '✓ Documento guardado en MySQL.';
      }
      return true;
    } catch (e) {
      if (docFeedback) {
        docFeedback.style.color = '#EF4444';
        docFeedback.textContent = 'Error de conexión al subir el documento.';
      }
      return false;
    } finally {
      if (docUploadBtn) docUploadBtn.disabled = false;
    }
  };

  docUploadBtn?.addEventListener('click', uploadIdentityDocument);

  // Quitar / cancelar una reserva pendiente antes de pagar
  root.querySelectorAll('[data-cancel-order]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const code = btn.dataset.cancelOrder;
      if (!code) return;
      btn.disabled = true;
      try {
        const res = await fetch('api/cancelar_orden.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({ codigo_orden: code }),
        });
        const data = await res.json();
        if (res.ok && data?.ok) {
          orders = orders.filter((o) => o.codigo_orden !== code);
          btn.closest('[data-order-group]')?.remove();
          updateSummaryUI();
          if (orders.length === 0) {
            window.location.href = 'mis-reservas.php?tab=por-pagar';
          }
        } else {
          setError(data?.message || 'No se pudo quitar la reserva.');
          btn.disabled = false;
        }
      } catch (e) {
        setError('Error de conexión al cancelar la reserva.');
        btn.disabled = false;
      }
    });
  });

  const renderStep3Success = (data) => {
    setStep(3);
    if (!resultBox) return;
    resultBox.innerHTML = `
      <div class="cart-result-icon" aria-hidden="true">
        <span class="material-symbols-rounded" style="font-size:38px;">check_circle</span>
      </div>
      <h2 style="margin:0 0 6px;font-size:1.55rem;">Pago y reserva exitosos</h2>
      <p style="margin:0;color:var(--muted);">Tu pago fue procesado y tu factura fiscal fue emitida.</p>

      <div class="cart-result-meta">
        <div><span style="color:var(--muted);">Código de reserva</span><br><strong>${data.codigo_orden}</strong></div>
        <div><span style="color:var(--muted);">N° Factura Fiscal</span><br><strong>${data.numero_factura}</strong></div>
        <div><span style="color:var(--muted);">Referencia de pago</span><br><strong>${data.referencia}</strong></div>
        <div><span style="color:var(--muted);">Total pagado</span><br><strong>$${Number(data.total).toFixed(2)} USD</strong></div>
      </div>

      <div class="cart-result-actions">
        <a class="cart-btn-primary" style="width:auto;" href="${data.boleto_url}">Ver mis boletos</a>
        <button type="button" class="btn btn-secondary" data-open-fiscal="${data.codigo_orden}">Ver / Imprimir Factura Fiscal</button>
        <a class="cart-btn-secondary" style="width:auto;margin-top:0;" href="mis-reservas.php?tab=pagadas">Ir a Mis reservas (Pagadas)</a>
      </div>
    `;

    resultBox.querySelector('[data-open-fiscal]')?.addEventListener('click', () => {
      window.RutasExpressFactura?.open(data.codigo_orden);
    });
  };

  const renderStep3Error = (msg) => {
    setStep(3);
    if (!resultBox) return;
    resultBox.innerHTML = `
      <div class="cart-result-icon is-error" aria-hidden="true">
        <span class="material-symbols-rounded" style="font-size:38px;">error</span>
      </div>
      <h2 style="margin:0 0 6px;font-size:1.5rem;">No se pudo realizar tu pago / reserva</h2>
      <p style="margin:0 0 20px;color:var(--muted);">${msg}</p>
      <div class="cart-result-actions">
        <button type="button" class="cart-btn-primary" style="width:auto;" data-retry-step2>Reintentar</button>
        <button type="button" class="cart-btn-secondary" style="width:auto;margin-top:0;" data-change-billing>Volver a editar datos</button>
      </div>
    `;
    resultBox.querySelector('[data-retry-step2]')?.addEventListener('click', () => setStep(2));
    resultBox.querySelector('[data-change-billing]')?.addEventListener('click', () => setStep(1));
  };

  // Botones oficiales de PayPal (PayPal + Tarjeta de débito o crédito) sobre fondo transparente
  const renderOfficialPayPalButtons = () => {
    if (!paypalContainer) return;
    if (typeof window.paypal === 'undefined' || typeof window.paypal.Buttons !== 'function') {
      setError('No se pudo cargar la pasarela de PayPal. Verifica tu conexión e intenta nuevamente.');
      return;
    }
    if (paypalRendered) return;
    paypalRendered = true;
    paypalContainer.innerHTML = '';

    let serverCreateMode = 'sandbox_local';

    window.paypal.Buttons({
      style: {
        layout: 'vertical',
        color: 'gold',
        shape: 'pill',
        height: 45,
        tagline: false,
      },
      createOrder: async (data, actions) => {
        setError('');
        const createRes = await fetch('paypal.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({
            action: 'create_order',
            ordenes: orders.map((o) => o.codigo_orden),
            billing: getBillingPayload(),
          }),
        });
        const createData = await createRes.json();
        if (!createRes.ok || !createData?.ok) {
          throw new Error(createData?.message || 'No se pudo iniciar la orden de pago.');
        }

        serverCreateMode = createData.mode || 'sandbox_local';
        if (serverCreateMode === 'rest_v2') {
          return createData.pp_order_id;
        }

        return actions.order.create({
          purchase_units: [{
            reference_id: orders.map((o) => o.codigo_orden).join(','),
            description: 'Rutas Express · Boletos de viaje',
            amount: {
              currency_code: 'USD',
              value: Number(createData.total).toFixed(2),
            },
          }],
        });
      },
      onApprove: async (data, actions) => {
        const finalizePayPal = async () => {
          let txId = data.orderID || '';
          if (serverCreateMode !== 'rest_v2' && actions?.order?.capture) {
            const details = await actions.order.capture();
            txId = details?.purchase_units?.[0]?.payments?.captures?.[0]?.id || details?.id || data.orderID;
          }

          const capRes = await fetch('paypal.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({
              action: 'capture_order',
              pp_order_id: data.orderID,
              pp_transaction_id: txId,
              ordenes: orders.map((o) => o.codigo_orden),
              billing: getBillingPayload(),
            }),
          });
          const capData = await capRes.json();
          if (!capRes.ok || !capData?.ok) {
            return { ok: false, message: capData?.message || 'No se pudo validar el cobro.' };
          }
          return {
            ok: true,
            codigoOrden: capData.codigo_orden,
            redirectUrl: capData.boleto_url,
            ...capData,
          };
        };

        if (window.RutasExpressPostCompra?.runWithTask) {
          const outcome = await new Promise((resolve) => {
            window.RutasExpressPostCompra.runWithTask(
              async () => {
                const r = await finalizePayPal();
                resolve(r);
                return r;
              },
              {
                logoLightUrl: 'assets/LOGO COMPLETO A COLOR.png',
                logoDarkUrl: 'assets/LOGO COMPLETO BLANCO.png',
                onRetry: () => setStep(2),
                onBack: () => setStep(1),
              }
            );
          });
          if (outcome?.ok) {
            renderStep3Success(outcome);
          } else if (outcome) {
            renderStep3Error(outcome.message);
          }
        }
      },
      onCancel: () => {
        setError('Cancelaste la ventana de pago. Tu reserva continúa pendiente por pagar.');
      },
      onError: (err) => {
        setError(err?.message || 'Ocurrió un error al procesar el pago. Tu reserva sigue pendiente.');
      },
    }).render('#paypal-button-container');
  };

  // Paso 1 -> Paso 2
  root.querySelector('[data-to-step2]')?.addEventListener('click', async () => {
    if (orders.length === 0) {
      setError('No tienes reservas pendientes en el carrito.');
      return;
    }

    const { nombre, cedula, correo, telefono } = getBillingPayload();
    if (!nombre || cedula.length < 5 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo)) {
      setError('Completa Nombre completo, Cédula/RIF y Correo electrónico válidos para tu factura.');
      return;
    }

    // Si el usuario adjuntó un archivo nuevo sin pulsar Guardar, subirlo automáticamente
    if (docFileInput?.files?.length > 0) {
      const uploaded = await uploadIdentityDocument();
      if (!uploaded) {
        setError('Verifica y sube correctamente tu documento de identidad para continuar.');
        return;
      }
    }

    if (!savedDoc || !savedDoc.id) {
      setError('Debes subir tu Cédula/DNI o Pasaporte (foto o PDF) antes de continuar al pago.');
      return;
    }

    if (reviewDetailsEl) {
      const ordersHtml = orders.map((o) => `
        <div style="padding:10px 0;border-bottom:1px solid var(--border);">
          <strong>${o.origen} → ${o.destino}</strong> (${o.codigo_orden})<br>
          <span style="font-size:0.84rem;color:var(--muted);">
            Viaje: ${o.fecha_viaje} · Asientos: ${o.asientos.map((s) => `${s.numero_asiento} (${s.clase})`).join(', ')}
          </span>
        </div>
      `).join('');

      reviewDetailsEl.innerHTML = `
        <p style="margin:0 0 8px;"><strong>Titular / Factura:</strong> ${nombre} · <strong>Cédula/RIF:</strong> ${cedula}</p>
        <p style="margin:0 0 12px;"><strong>Correo:</strong> ${correo}${telefono ? ` · <strong>Teléfono:</strong> ${telefono}` : ''}</p>
        ${ordersHtml}
      `;
    }

    setStep(2);
    renderOfficialPayPalButtons();
  });

  root.querySelector('[data-back-step1]')?.addEventListener('click', () => setStep(1));

  updateSummaryUI();
})();
