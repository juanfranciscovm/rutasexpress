<?php
// Selector de asientos y equipaje (WIREFRAMES 5)
$route = $route ?? null;
if (!$route) return;
$map = booking_seat_map();
$base = (float) ($route['precio'] ?? 0);
$isIntl = ($route['tipo'] ?? 'nacional') === 'internacional';
?>
<div class="modal-backdrop seat-backdrop is-open" id="seat-modal" aria-hidden="false">
  <div class="modal-panel seat-modal" role="dialog" aria-modal="true" aria-labelledby="seat-title">
    <div class="modal-head">
      <div>
        <p class="eyebrow">Reserva</p>
        <h2 id="seat-title">Elige tu asiento</h2>
      </div>
      <a class="modal-close" href="<?= e(base_url('ruta-detalle.php?id=' . urlencode((string)$route['id']))) ?>" aria-label="Cerrar selector">
        <span class="material-symbols-rounded" aria-hidden="true">close</span>
      </a>
    </div>

    <form class="seat-layout" action="<?= e(base_url('resumen-reserva.php')) ?>" method="post" enctype="multipart/form-data" data-seat-form data-base="<?= e((string)$base) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="route_id" value="<?= e((string)$route['id']) ?>">
      <input type="hidden" name="seat_class" value="General" data-seat-class>
      <input type="hidden" name="seat_number" value="" data-seat-number>

      <section class="seat-map-col">
        <div class="seat-map-card">
          <div class="seat-map-head">
            <h3>Mapa de asientos</h3>
            <p><?= e($route['origen']) ?> → <?= e($route['destino']) ?></p>
          </div>
          <div class="bus-shell">
            <div class="bus-top">
              <span><span class="material-symbols-rounded" aria-hidden="true">directions_bus</span> Conductor</span>
              <span>Acceso <span class="material-symbols-rounded" aria-hidden="true">door_open</span></span>
            </div>
            <div class="bus-body">
              <div class="bus-grid" role="group" aria-label="Mapa de asientos Marcopolo G8 Paradiso 1800 DD">
                <?php
                $rows = ['01','02','03','04','05','06','07','08','09','10','11','12'];
                foreach ($rows as $row):
                  foreach (['A','B','PASILLO','C','D'] as $col):
                    if ($col === 'PASILLO') {
                      if ($row === '01') echo '<div class="bus-aisle" aria-hidden="true"><span>Pasillo</span></div>';
                      else echo '<div class="bus-aisle-spacer" aria-hidden="true"></div>';
                      continue;
                    }
                    $seat = $row.$col;
                    $isVip = in_array($seat, $map['vip'], true);
                    $isOcc = in_array($seat, $map['occupied'], true);
                    $cls = $isOcc ? 'is-occupied' : ($isVip ? 'is-vip' : 'is-general');
                    $label = $seat . ($isVip ? ' VIP' : ' General') . ($isOcc ? ' ocupado' : ' disponible');
                ?>
                  <button type="button" class="seat-btn <?= $cls ?>" data-seat="<?= e($seat) ?>" data-class="<?= $isVip ? 'VIP' : 'General' ?>" <?= $isOcc ? 'disabled aria-disabled="true"' : 'aria-pressed="false"' ?> aria-label="<?= e($label) ?>">
                    <?php if ($isOcc): ?><span class="material-symbols-rounded" aria-hidden="true">close</span><?php else: ?><?= e($seat) ?><?php endif; ?>
                  </button>
                <?php endforeach; endforeach; ?>
              </div>
            </div>
          </div>
          <div class="seat-legend" role="group" aria-label="Leyenda de asientos">
            <span><i class="legend-dot general"></i>General disponible</span>
            <span><i class="legend-dot vip"></i>VIP disponible</span>
            <span><i class="legend-dot selected"></i>Tu selección</span>
            <span><i class="legend-dot occupied"></i>Ocupado / en reserva</span>
          </div>
          <div class="seat-tabs" role="group" aria-label="Tipo de asiento">
            <button type="button" class="seat-tab is-active" data-focus-class="General" aria-pressed="true">Asiento General</button>
            <button type="button" class="seat-tab" data-focus-class="VIP" aria-pressed="false">Asiento VIP</button>
          </div>
        </div>
      </section>

      <section class="seat-config-col">
        <p class="seat-dynamic-price" data-seat-price>$<?= e(number_format($base, 2)) ?></p>
        <p class="seat-summary-line" data-seat-summary><?= e($route['origen']) ?> → <?= e($route['destino']) ?> · Selecciona un asiento</p>
        <div class="seat-selection-pill"><span>Asiento</span> <strong data-seat-label>N.° -- · General</strong></div>

        <div class="config-block">
          <label for="luggage-kg" class="config-label">Peso del equipaje (kg)</label>
          <div class="stepper">
            <button type="button" class="stepper-btn" data-kg-minus aria-label="Disminuir kilogramos"><span class="material-symbols-rounded">remove</span></button>
            <input id="luggage-kg" name="luggage_kg" type="number" min="0" max="50" step="1" value="0" inputmode="numeric" data-kg-input>
            <button type="button" class="stepper-btn" data-kg-plus aria-label="Aumentar kilogramos"><span class="material-symbols-rounded">add</span></button>
          </div>
          <p class="config-help">Costo adicional: $1.50 por kg. <span data-luggage-cost>$0.00</span></p>
        </div>

        <div class="config-block">
          <label for="doc-type" class="config-label">Documento del pasajero</label>
          <select id="doc-type" name="doc_type" required>
            <option value="cedula" <?= $isIntl ? '' : 'selected' ?>>Cédula / DNI</option>
            <option value="pasaporte" <?= $isIntl ? 'selected' : '' ?>>Pasaporte</option>
          </select>
          <p class="config-help"><?= $isIntl ? 'Ruta internacional: se exige pasaporte vigente.' : 'Aceptado: Cédula, DNI o Pasaporte.' ?></p>
          <label class="upload-inline" for="doc-file">
            <span class="material-symbols-rounded" aria-hidden="true">upload_file</span>
            <span>Cargar documento (PDF/JPG/PNG)</span>
            <input id="doc-file" name="doc_file" type="file" accept=".pdf,.jpg,.jpeg,.png">
          </label>
        </div>

        <div class="seat-toast" data-seat-toast role="status" aria-live="polite" hidden>
          <span class="material-symbols-rounded" aria-hidden="true">check_circle</span>
          <span>Asiento seleccionado exitosamente</span>
        </div>

        <button type="submit" class="btn btn-primary seat-submit" data-add-seat disabled>Agregar a mi reserva</button>
      </section>
    </form>
  </div>
</div>
