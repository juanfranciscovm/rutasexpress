import { openModal } from './modal.js';
import { escapeHtml, formatCurrency, formatDateOnly, renderBadge } from './ui.js';

/**
 * Modal visual de Factura y Comprobante de Reserva.
 * Alineado con el diseño de "Reserva confirmada / Factura" de Rutas Express
 * y alimentado directamente con las entidades RESERVAS, PASAJERO, EQUIPAJES,
 * SERVICIO/RESERVA_SERVICIOS y PAGOS del esquema ER.
 */
export function openFacturaModal(reserva) {
  const nombreCliente = reserva.pasajero
    ? `${reserva.pasajero.nombre} ${reserva.pasajero.apellido}`.trim().toUpperCase()
    : (reserva.usuario?.username || 'CLIENTE TAQUILLA').toUpperCase();

  const documentoTexto = reserva.pasajero
    ? `${reserva.pasajero.tipoDocumentoNombre}: ${reserva.pasajero.numero_documento}`
    : 'Sin documento registrado';

  const correoCliente = reserva.usuario?.email || 'Taquilla / Venta presencial';
  const fechaFactura = formatDateOnly(reserva.pago?.fecha_pago || reserva.fecha_creacion);
  const numeroFactura = String(reserva.pago?.id_pago || reserva.id_reserva).padStart(10, '0');

  const items = [
    {
      descripcion: `BOLETO ${String(reserva.asiento?.claseNombre || 'GENERAL').toUpperCase()} (${reserva.viaje?.ruta?.origen || ''} → ${reserva.viaje?.ruta?.destino || ''} · Asiento ${reserva.asiento?.numero || '—'})`,
      precio: Number(reserva.precio_cobrado || 0),
      cantidad: 1,
      total: Number(reserva.precio_cobrado || 0),
    },
  ];

  if (Array.isArray(reserva.equipajes) && reserva.equipajes.length > 0) {
    const eqTotal = reserva.equipajes.reduce((acc, e) => acc + Number(e.precio_cobrado || 0), 0);
    items.push({
      descripcion: `EQUIPAJE FACTURADO (${reserva.pesoEquipajeTotal.toFixed(1)} kg)`,
      precio: eqTotal,
      cantidad: reserva.equipajes.length,
      total: eqTotal,
    });
  }

  if (Array.isArray(reserva.serviciosExtra) && reserva.serviciosExtra.length > 0) {
    reserva.serviciosExtra.forEach((extra) => {
      const price = Number(extra.servicio?.precio_base || 0);
      items.push({
        descripcion: `SERVICIO ADICIONAL: ${String(extra.servicio?.nombre || 'Extra').toUpperCase()}`,
        precio: price,
        cantidad: 1,
        total: price,
      });
    });
  }

  const totalFactura = items.reduce((acc, item) => acc + item.total, 0);

  openModal({
    title: `Comprobante y Factura — ${reserva.codigo}`,
    size: 'lg',
    bodyHtml: `
      <div class="factura-sheet" id="facturaPrintArea">
        <div class="factura-status-hero">
          <div class="factura-status-icon">
            <span class="material-symbols-rounded" aria-hidden="true">directions_bus</span>
          </div>
          <div>
            <div class="factura-status-eyebrow">
              RESERVA ${escapeHtml(String(reserva.estado || 'confirmada').toUpperCase())}
              ${renderBadge(reserva.estado)}
            </div>
            <h3>Comprobante de Viaje</h3>
            <p>N.º de reserva: <strong>#${escapeHtml(reserva.codigo)}</strong> · Ref. Pago: <strong>${escapeHtml(reserva.pago?.referencia || 'Pendiente')}</strong></p>
          </div>
        </div>

        <h4 class="factura-heading">Factura</h4>
        <hr class="factura-divider">

        <div class="factura-client-block">
          <div class="factura-client-title">INFORMACIÓN DEL CLIENTE</div>
          <div class="factura-client-grid">
            <div>
              <div><strong>NOMBRE:</strong> ${escapeHtml(nombreCliente)}</div>
              <div><strong>DOCUMENTO:</strong> ${escapeHtml(documentoTexto)}</div>
              <div><strong>CORREO:</strong> ${escapeHtml(correoCliente)}</div>
            </div>
            <div>
              <div><strong>FECHA:</strong> ${escapeHtml(fechaFactura)}</div>
              <div><strong>NÚMERO DE FACTURA:</strong> <span class="num-tabular">${escapeHtml(numeroFactura)}</span></div>
              <div><strong>MÉTODO:</strong> ${escapeHtml(reserva.pago?.metodoNombre || 'Pendiente')} (${escapeHtml(reserva.pago?.datosEnmascarados || '—')})</div>
            </div>
          </div>
        </div>

        <div class="table-scroll">
          <table class="factura-table">
            <thead>
              <tr>
                <th>DESCRIPCIÓN</th>
                <th>PRECIO</th>
                <th>CANTIDAD</th>
                <th>TOTAL</th>
              </tr>
            </thead>
            <tbody>
              ${items
                .map(
                  (item) => `
                  <tr>
                    <td>${escapeHtml(item.descripcion)}</td>
                    <td class="num-tabular">${formatCurrency(item.precio)}</td>
                    <td class="num-tabular">${item.cantidad}</td>
                    <td class="num-tabular">${formatCurrency(item.total)}</td>
                  </tr>`
                )
                .join('')}
            </tbody>
          </table>
        </div>

        <div class="factura-total-bar">
          <span>TOTAL:</span>
          <strong class="num-tabular">${formatCurrency(totalFactura)}</strong>
        </div>

        <div class="factura-brand-footer">
          <div class="factura-brand-logo">
            <img src="./assets/isotipo-color.svg" alt="Rutas Express">
            <div>
              <strong>RUTAS EXPRESS</strong>
              <span>Conectando caminos, acortando distancias</span>
            </div>
          </div>
          <div class="factura-brand-contact">
            <div>@rutasexpress</div>
            <div><strong>AUTOBÚS:</strong> ${escapeHtml(reserva.viaje?.autobus?.placa || '—')} · ${escapeHtml(reserva.viaje?.modelo?.marca || '')}</div>
            <div><strong>CORREO:</strong> atencionalcliente@rutasexpress.com</div>
          </div>
        </div>
      </div>
    `,
    footerHtml: `
      <button type="button" class="btn btn-secondary" data-modal-close>Cerrar</button>
      <button type="button" id="btnPrintFactura" class="btn btn-primary">
        <span class="material-symbols-rounded" style="font-size:17px;" aria-hidden="true">print</span>
        Imprimir Factura
      </button>
    `,
    onMount: () => {
      document.getElementById('btnPrintFactura')?.addEventListener('click', () => {
        window.print();
      });
    },
  });
}
