<?php
declare(strict_types=1);

$adminTitle = 'Taquilla (POS) | Rutas Express';
$adminActive = 'pos';
$adminPageTitle = 'Taquilla (POS)';
$adminBreadcrumb = 'Inicio / Ventas y taquilla presencial';
require __DIR__ . '/../includes/admin-shell-start.php';
require_once __DIR__ . '/../config/puente.php';
require_once __DIR__ . '/../config/booking.php';
booking_ensure_session();

// Cargar rutas activas desde MySQL
$rutas = $pdo->query("
    SELECT id_ruta, origen, destino, duracion_estimada, precio_base,
           COALESCE(precio_vip, precio_base + 15.00) AS precio_vip,
           COALESCE(hora_salida, '08:00 AM') AS hora_salida,
           es_internacional
    FROM rutas
    WHERE COALESCE(activo, 1) = 1
    ORDER BY id_ruta ASC
")->fetchAll(PDO::FETCH_ASSOC);

$selectedRutaId = (int) ($_POST['ruta_id'] ?? $_GET['ruta_id'] ?? ($rutas[0]['id_ruta'] ?? 1));
$selectedRuta = null;
foreach ($rutas as $r) {
    if ((int) $r['id_ruta'] === $selectedRutaId) {
        $selectedRuta = $r;
        break;
    }
}
if (!$selectedRuta && $rutas) {
    $selectedRuta = $rutas[0];
    $selectedRutaId = (int) $selectedRuta['id_ruta'];
}

$fechaViaje = trim((string) ($_POST['fecha_viaje'] ?? $_GET['fecha_viaje'] ?? date('Y-m-d', strtotime('+1 day'))));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaViaje)) {
    $fechaViaje = date('Y-m-d', strtotime('+1 day'));
}

// Consultar asientos ocupados en MySQL para la ruta seleccionada
$occStmt = $pdo->prepare("
    SELECT numero_asiento
    FROM reservas_asientos
    WHERE ruta_id = ? AND estado = 'confirmada'
");
$occStmt->execute([$selectedRutaId]);
$occupiedSeats = array_map('intval', $occStmt->fetchAll(PDO::FETCH_COLUMN));

$feedback = '';
$feedbackType = 'success';
$emittedCode = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_emitir_pos'])) {
    if (!verify_csrf()) {
        $feedback = 'La sesión del formulario expiró. Recarga e intenta de nuevo.';
        $feedbackType = 'error';
    } else {
        $seatsRaw = (string) ($_POST['selected_seats'] ?? '');
        $seatNums = array_values(array_unique(array_filter(array_map('intval', explode(',', $seatsRaw)), static fn($n) => $n >= 1 && $n <= 40)));
        $pasajeroNombre = trim((string) ($_POST['pasajero_nombre'] ?? ''));
        $pasajeroDoc    = trim((string) ($_POST['pasajero_doc'] ?? ''));
        $pasajeroTel    = trim((string) ($_POST['pasajero_tel'] ?? ''));
        $pasajeroEmail  = trim((string) ($_POST['pasajero_email'] ?? ''));
        $kg             = max(0.0, (float) ($_POST['kg'] ?? 0));
        $metodoPago     = trim((string) ($_POST['metodo_pago'] ?? 'efectivo'));

        if (!$selectedRuta) {
            $feedback = 'Selecciona una ruta válida.';
            $feedbackType = 'error';
        } elseif (count($seatNums) === 0) {
            $feedback = 'Selecciona al menos un asiento disponible en el mapa.';
            $feedbackType = 'error';
        } elseif ($pasajeroNombre === '' || $pasajeroDoc === '') {
            $feedback = 'Ingresa el nombre completo y documento del pasajero.';
            $feedbackType = 'error';
        } else {
            // Verificar conflictos en MySQL
            $conflict = array_intersect($seatNums, $occupiedSeats);
            if (count($conflict) > 0) {
                $feedback = 'Los asientos ' . implode(', ', $conflict) . ' ya fueron ocupados. Selecciona otros.';
                $feedbackType = 'error';
            } else {
                try {
                    $pdo->beginTransaction();

                    $precioBase = (float) $selectedRuta['precio_base'];
                    $precioVip  = (float) $selectedRuta['precio_vip'];
                    $luggageFee = round($kg * 1.50, 2);
                    $totalOrden = $luggageFee;

                    $seatItems = [];
                    foreach ($seatNums as $num) {
                        $isVip = $num >= 29;
                        $piso  = $isVip ? 2 : 1;
                        $clase = $isVip ? 'VIP' : 'General';
                        $precioAsiento = $isVip ? $precioVip : $precioBase;
                        $totalOrden += $precioAsiento;
                        $seatItems[] = [
                            'numero' => $num,
                            'piso'   => $piso,
                            'clase'  => $clase,
                            'precio' => $precioAsiento,
                        ];
                    }

                    $codigoOrden = 'REX-' . strtoupper(bin2hex(random_bytes(3))) . '-' . date('His');
                    $taquilleroId = !empty($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

                    $ordStmt = $pdo->prepare("
                        INSERT INTO ordenes_reserva
                            (codigo_orden, ruta_id, usuario_id, cantidad_asientos, equipaje_maleta, equipaje_mano, peso_kg, precio_total, estado, estado_pago, fecha_viaje)
                        VALUES (?, ?, ?, ?, 1, 1, ?, ?, 'confirmada', 'pagada', ?)
                    ");
                    $ordStmt->execute([
                        $codigoOrden,
                        $selectedRutaId,
                        $taquilleroId,
                        count($seatItems),
                        $kg,
                        round($totalOrden, 2),
                        $fechaViaje,
                    ]);

                    $seatStmt = $pdo->prepare("
                        INSERT INTO reservas_asientos
                            (codigo_orden, ruta_id, usuario_id, piso, clase, numero_asiento, equipaje_maleta, equipaje_mano, peso_kg, precio_total, codigo_reserva, estado, estado_pago)
                        VALUES (?, ?, ?, ?, ?, ?, 1, 1, ?, ?, ?, 'confirmada', 'pagada')
                    ");
                    foreach ($seatItems as $si) {
                        $codRes = 'RES-' . $si['numero'] . '-' . strtoupper(bin2hex(random_bytes(2)));
                        $seatStmt->execute([
                            $codigoOrden,
                            $selectedRutaId,
                            $taquilleroId,
                            $si['piso'],
                            $si['clase'],
                            $si['numero'],
                            round($kg / count($seatItems), 2),
                            round($si['precio'], 2),
                            $codRes,
                        ]);
                    }

                    $metodoDb = $metodoPago === 'paypal' ? 'paypal' : 'tarjeta';
                    $refPago = 'POS-' . strtoupper($metodoPago) . '-' . date('YmdHis');
                    $pagoStmt = $pdo->prepare("
                        INSERT INTO pagos_ordenes
                            (codigo_orden, usuario_id, metodo, referencia, ultimos_4, marca_tarjeta, monto_total, moneda, estado)
                        VALUES (?, ?, ?, ?, 'POS0', ?, ?, 'USD', 'completado')
                    ");
                    $pagoStmt->execute([
                        $codigoOrden,
                        $taquilleroId,
                        $metodoDb,
                        $refPago,
                        ucfirst($metodoPago),
                        round($totalOrden, 2),
                    ]);
                    $pagoId = (int) $pdo->lastInsertId();

                    // Emitir factura fiscal si existe la tabla
                    try {
                        $numFactura = 'FAC-' . date('Ymd') . '-' . str_pad((string) $pagoId, 5, '0', STR_PAD_LEFT);
                        $facStmt = $pdo->prepare("
                            INSERT INTO facturas_fiscales
                                (numero_factura, codigo_orden, pago_id, usuario_id, razon_social, cedula_rif, correo, telefono, subtotal, iva_monto, total_pagado)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0.00, ?)
                        ");
                        $facStmt->execute([
                            $numFactura,
                            $codigoOrden,
                            $pagoId,
                            $taquilleroId,
                            $pasajeroNombre,
                            $pasajeroDoc,
                            $pasajeroEmail ?: 'taquilla@rutasexpress.com',
                            $pasajeroTel ?: 'Taquilla presencial',
                            round($totalOrden, 2),
                            round($totalOrden, 2),
                        ]);
                    } catch (Throwable $e) {
                        // Opcional si la tabla no existiera
                    }

                    $pdo->commit();
                    $emittedCode = $codigoOrden;
                    $occupiedSeats = array_merge($occupiedSeats, $seatNums);
                    $feedback = "Venta emitida en taquilla correctamente. Orden {$codigoOrden} por $" . number_format($totalOrden, 2) . ".";
                    $feedbackType = 'success';
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('taquilla/index.php error: ' . $e->getMessage());
                    $feedback = 'No se pudo procesar la venta en MySQL. Intenta de nuevo.';
                    $feedbackType = 'error';
                }
            }
        }
    }
}
?>

<style>
.pos-grid {
  display: grid;
  grid-template-columns: 1.15fr 1fr;
  gap: 24px;
  align-items: start;
}
@media (max-width: 1024px) {
  .pos-grid { grid-template-columns: 1fr; }
}
.pos-form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
}
@media (max-width: 600px) {
  .pos-form-grid { grid-template-columns: 1fr; }
}
.pos-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.pos-field.is-full { grid-column: 1 / -1; }
.pos-field label {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--text-muted);
}
.pos-field input,
.pos-field select {
  width: 100%;
  min-height: 44px;
  padding: 10px 12px;
  border-radius: 10px;
  border: 1px solid var(--border-strong);
  background: var(--input-bg);
  color: var(--text);
  font-family: inherit;
  font-size: 0.9rem;
}
.pos-field input:focus,
.pos-field select:focus {
  outline: none;
  border-color: var(--color-route-blue);
  box-shadow: var(--shadow-input-focus);
}
.pos-seat-legend {
  display: flex;
  flex-wrap: wrap;
  gap: 14px;
  margin: 12px 0 16px;
  font-size: 0.8rem;
  color: var(--text-muted);
}
.pos-legend-item {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.pos-swatch {
  width: 14px;
  height: 14px;
  border-radius: 4px;
  border: 1px solid var(--border-strong);
  display: inline-block;
}
.pos-swatch.is-free { background: var(--surface); }
.pos-swatch.is-busy { background: var(--border-strong); opacity: 0.6; }
.pos-swatch.is-sel { background: var(--color-express); border-color: var(--color-express); }
.pos-deck-title {
  font-size: 0.78rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--text-muted);
  margin: 14px 0 8px;
}
.pos-seats-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 8px;
}
.pos-seats-grid.is-vip {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}
.pos-seat-btn {
  min-height: 40px;
  border-radius: 8px;
  border: 1px solid var(--border-strong);
  background: var(--surface);
  color: var(--text);
  font-weight: 700;
  font-size: 0.84rem;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: background 0.15s, color 0.15s, border-color 0.15s, transform 0.1s;
}
.pos-seat-btn:hover:not(:disabled) {
  border-color: var(--color-route-blue);
  transform: translateY(-1px);
}
.pos-seat-btn.is-selected {
  background: var(--color-express);
  border-color: var(--color-express);
  color: #fff;
}
.pos-seat-btn:disabled {
  background: var(--bg-muted);
  color: var(--text-muted);
  opacity: 0.55;
  cursor: not-allowed;
  text-decoration: line-through;
}
.pos-summary-box {
  margin-top: 18px;
  padding: 16px;
  border-radius: 12px;
  background: var(--bg-soft);
  border: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.pos-summary-row {
  display: flex;
  justify-content: space-between;
  font-size: 0.88rem;
  color: var(--text-muted);
}
.pos-summary-row.is-total {
  border-top: 1px solid var(--border);
  padding-top: 10px;
  margin-top: 4px;
  font-size: 1.08rem;
  font-weight: 700;
  color: var(--text);
}
.pos-alert {
  padding: 14px 18px;
  border-radius: 12px;
  margin-bottom: 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
  font-weight: 500;
}
.pos-alert.is-success {
  background: rgba(34, 197, 94, 0.12);
  color: var(--color-success-ink);
  border: 1px solid rgba(34, 197, 94, 0.35);
}
.pos-alert.is-error {
  background: var(--color-error-bg);
  color: var(--color-error-text);
  border: 1px solid var(--color-error-border);
}
</style>

<?php if ($feedback): ?>
  <div class="pos-alert <?= $feedbackType === 'error' ? 'is-error' : 'is-success' ?>" role="status">
    <span><?= e($feedback) ?></span>
    <?php if ($emittedCode !== ''): ?>
      <a class="btn btn-primary btn-sm" href="<?= e(base_url('boleto.php?codigo=' . urlencode($emittedCode))) ?>" target="_blank" rel="noopener">
        <span class="material-symbols-rounded" aria-hidden="true">confirmation_number</span>
        Ver Boleto y Factura
      </a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<form method="post" id="posSaleForm">
  <?= csrf_field() ?>
  <input type="hidden" name="action_emitir_pos" value="1">
  <input type="hidden" name="selected_seats" id="posSelectedSeatsInput" value="">

  <div class="pos-grid">
    <!-- Columna izquierda: Ruta + Mapa de Asientos -->
    <section class="admin-card">
      <h2 class="card-title">1. Ruta y Selección de Asientos</h2>

      <div class="pos-form-grid">
        <div class="pos-field is-full">
          <label for="posRutaSelect">Ruta disponible (MySQL)</label>
          <select id="posRutaSelect" name="ruta_id" onchange="window.location.href='?ruta_id='+this.value+'&fecha_viaje='+encodeURIComponent(document.getElementById('posFecha').value)">
            <?php foreach ($rutas as $r): ?>
              <option value="<?= (int) $r['id_ruta'] ?>"
                      data-base="<?= e((string) $r['precio_base']) ?>"
                      data-vip="<?= e((string) $r['precio_vip']) ?>"
                      <?= (int) $r['id_ruta'] === $selectedRutaId ? 'selected' : '' ?>>
                <?= e($r['origen'] . ' → ' . $r['destino'] . ' · Base $' . number_format((float) $r['precio_base'], 2) . ' / VIP $' . number_format((float) $r['precio_vip'], 2) . ' (' . $r['hora_salida'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="pos-field">
          <label for="posFecha">Fecha de salida</label>
          <input id="posFecha" name="fecha_viaje" type="date" value="<?= e($fechaViaje) ?>" required>
        </div>

        <div class="pos-field">
          <label>Horario programado</label>
          <input type="text" value="<?= e((string) ($selectedRuta['hora_salida'] ?? '08:00 AM')) ?>" readonly>
        </div>
      </div>

      <div class="pos-seat-legend">
        <span class="pos-legend-item"><span class="pos-swatch is-free"></span> Disponible</span>
        <span class="pos-legend-item"><span class="pos-swatch is-sel"></span> Seleccionado</span>
        <span class="pos-legend-item"><span class="pos-swatch is-busy"></span> Ocupado</span>
      </div>

      <div class="pos-deck-title">Piso 1 · Clase General ($<?= number_format((float) ($selectedRuta['precio_base'] ?? 25), 2) ?>)</div>
      <div class="pos-seats-grid">
        <?php for ($s = 1; $s <= 28; $s++):
          $isOcc = in_array($s, $occupiedSeats, true);
        ?>
          <button type="button"
                  class="pos-seat-btn"
                  data-seat="<?= $s ?>"
                  data-clase="General"
                  data-price="<?= e((string) ($selectedRuta['precio_base'] ?? 25)) ?>"
                  <?= $isOcc ? 'disabled title="Asiento ocupado"' : '' ?>>
            <?= str_pad((string) $s, 2, '0', STR_PAD_LEFT) ?>
          </button>
        <?php endfor; ?>
      </div>

      <div class="pos-deck-title">Piso 2 · Clase VIP ($<?= number_format((float) ($selectedRuta['precio_vip'] ?? 40), 2) ?>)</div>
      <div class="pos-seats-grid is-vip">
        <?php for ($s = 29; $s <= 40; $s++):
          $isOcc = in_array($s, $occupiedSeats, true);
        ?>
          <button type="button"
                  class="pos-seat-btn"
                  data-seat="<?= $s ?>"
                  data-clase="VIP"
                  data-price="<?= e((string) ($selectedRuta['precio_vip'] ?? 40)) ?>"
                  <?= $isOcc ? 'disabled title="Asiento ocupado"' : '' ?>>
            <?= $s ?> VIP
          </button>
        <?php endfor; ?>
      </div>
    </section>

    <!-- Columna derecha: Pasajero + Cobro -->
    <section class="admin-card">
      <h2 class="card-title">2. Datos del Pasajero y Cobro</h2>

      <div class="pos-form-grid">
        <div class="pos-field is-full">
          <label for="posNombre">Nombre completo / Razón social *</label>
          <input id="posNombre" name="pasajero_nombre" type="text" required placeholder="Ej. María González">
        </div>

        <div class="pos-field">
          <label for="posDoc">Cédula / Pasaporte *</label>
          <input id="posDoc" name="pasajero_doc" type="text" required placeholder="Ej. V-24.512.890">
        </div>

        <div class="pos-field">
          <label for="posTel">Teléfono</label>
          <input id="posTel" name="pasajero_tel" type="tel" placeholder="+58 412-0000000">
        </div>

        <div class="pos-field is-full">
          <label for="posEmail">Correo electrónico (opcional para envío de boleto)</label>
          <input id="posEmail" name="pasajero_email" type="email" placeholder="cliente@correo.com">
        </div>

        <div class="pos-field">
          <label for="posKg">Equipaje adicional (kg · $1.50/kg)</label>
          <input id="posKg" name="kg" type="number" min="0" step="0.5" value="0">
        </div>

        <div class="pos-field">
          <label for="posMetodo">Método de cobro en taquilla</label>
          <select id="posMetodo" name="metodo_pago">
            <option value="efectivo">Efectivo (USD)</option>
            <option value="punto">Punto de Venta / Tarjeta</option>
            <option value="transferencia">Transferencia / Pago Móvil</option>
          </select>
        </div>
      </div>

      <div class="pos-summary-box">
        <div class="pos-summary-row">
          <span>Asientos seleccionados:</span>
          <strong id="posSummarySeats">Ninguno</strong>
        </div>
        <div class="pos-summary-row">
          <span>Subtotal boletos:</span>
          <span id="posSummaryTickets">$0.00</span>
        </div>
        <div class="pos-summary-row">
          <span>Equipaje extra:</span>
          <span id="posSummaryLuggage">$0.00</span>
        </div>
        <div class="pos-summary-row is-total">
          <span>Total a cobrar:</span>
          <span id="posSummaryTotal">$0.00</span>
        </div>
      </div>

      <div class="admin-actions" style="margin-top: 18px;">
        <button type="submit" class="btn btn-primary" style="flex:1;">
          <span class="material-symbols-rounded" aria-hidden="true">point_of_sale</span>
          Emitir venta y generar boleto
        </button>
      </div>
    </section>
  </div>
</form>

<script>
(function () {
  const selected = new Map(); // seat -> price
  const hiddenInput = document.getElementById('posSelectedSeatsInput');
  const kgInput = document.getElementById('posKg');
  const lblSeats = document.getElementById('posSummarySeats');
  const lblTickets = document.getElementById('posSummaryTickets');
  const lblLuggage = document.getElementById('posSummaryLuggage');
  const lblTotal = document.getElementById('posSummaryTotal');

  function updateSummary() {
    const keys = Array.from(selected.keys()).sort((a, b) => a - b);
    hiddenInput.value = keys.join(',');
    lblSeats.textContent = keys.length ? keys.join(', ') : 'Ninguno';
    let ticketsSum = 0;
    selected.forEach((p) => { ticketsSum += p; });
    const kg = Math.max(0, parseFloat(kgInput?.value || '0') || 0);
    const lugSum = kg * 1.5;
    lblTickets.textContent = '$' + ticketsSum.toFixed(2);
    lblLuggage.textContent = '$' + lugSum.toFixed(2);
    lblTotal.textContent = '$' + (ticketsSum + lugSum).toFixed(2);
  }

  document.querySelectorAll('.pos-seat-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const num = parseInt(btn.dataset.seat || '0', 10);
      const price = parseFloat(btn.dataset.price || '0');
      if (!num) return;
      if (selected.has(num)) {
        selected.delete(num);
        btn.classList.remove('is-selected');
      } else {
        selected.set(num, price);
        btn.classList.add('is-selected');
      }
      updateSummary();
    });
  });

  kgInput?.addEventListener('input', updateSummary);
  updateSummary();
})();
</script>

<?php require __DIR__ . '/../includes/admin-shell-end.php'; ?>
