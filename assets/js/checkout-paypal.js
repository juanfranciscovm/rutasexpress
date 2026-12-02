(function () {
  const wrap = document.getElementById('paypal-checkout-wrap');
  const container = document.getElementById('paypal-button-container');
  const feedbackEl = document.querySelector('[data-paypal-feedback]');
  const cardForm = document.querySelector('.card-form');
  const form = document.querySelector('form.checkout-grid');
  const payBtn = form?.querySelector('button[name="action"][value="pay"]');
  const radios = Array.from(document.querySelectorAll('input[name="metodo_pago"]'));

  if (!wrap || !container || !form || radios.length === 0) return;

  const totalUsd = Number(wrap.dataset.paypalTotal || '0');
  let paypalRendered = false;

  const showFeedback = (msg) => {
    if (!feedbackEl) return;
    if (!msg) {
      feedbackEl.hidden = true;
      feedbackEl.textContent = '';
      return;
    }
    feedbackEl.textContent = msg;
    feedbackEl.hidden = false;
  };

  const renderPayPal = () => {
    if (paypalRendered) return;
    if (typeof window.paypal === 'undefined' || typeof window.paypal.Buttons !== 'function') {
      showFeedback('No se pudo cargar el SDK de PayPal. Verifica tu conexión e intenta nuevamente.');
      return;
    }
    if (!Number.isFinite(totalUsd) || totalUsd <= 0) {
      showFeedback('El monto de la reserva debe ser mayor a $0.00 USD.');
      return;
    }

    paypalRendered = true;
    container.innerHTML = '';

    window.paypal.Buttons({
      style: {
        layout: 'vertical',
        color: 'gold',
        shape: 'pill',
        height: 45,
        tagline: false,
      },
      createOrder: (data, actions) => {
        showFeedback('');
        return actions.order.create({
          purchase_units: [{
            description: 'Rutas Express · Pasajes de transporte',
            amount: {
              currency_code: 'USD',
              value: totalUsd.toFixed(2),
            },
          }],
        });
      },
      onApprove: async (data, actions) => {
        showFeedback('');
        try {
          const detalles = await actions.order.capture();
          const txId = detalles?.purchase_units?.[0]?.payments?.captures?.[0]?.id
            || detalles?.id
            || data.orderID
            || '';

          const orderInput = document.getElementById('paypal_order_id');
          const txInput = document.getElementById('paypal_tx_id');
          if (orderInput) orderInput.value = data.orderID || txId;
          if (txInput) txInput.value = txId;

          const hiddenAction = document.createElement('input');
          hiddenAction.type = 'hidden';
          hiddenAction.name = 'action';
          hiddenAction.value = 'pay';
          form.appendChild(hiddenAction);
          form.submit();
        } catch (err) {
          showFeedback(err?.message || 'No se pudo completar la captura del pago con PayPal.');
        }
      },
      onCancel: () => {
        showFeedback('Cancelaste el pago en PayPal. Tu reserva sigue disponible para reintentar o cambiar de método.');
      },
      onError: (err) => {
        showFeedback(err?.message || 'Ocurrió un error con la pasarela de PayPal. Intenta de nuevo.');
      },
    }).render('#paypal-button-container');
  };

  const syncMethodUI = () => {
    const selected = radios.find((r) => r.checked)?.value || 'tarjeta';
    const isPayPal = selected === 'paypal';

    if (cardForm) cardForm.hidden = isPayPal;
    if (payBtn) payBtn.hidden = isPayPal;
    wrap.hidden = !isPayPal;

    if (isPayPal) {
      renderPayPal();
    } else {
      showFeedback('');
    }
  };

  radios.forEach((r) => r.addEventListener('change', syncMethodUI));
  syncMethodUI();
})();
