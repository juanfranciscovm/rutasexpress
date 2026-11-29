<?php
$adminTitle = 'Dashboard | Rutas Express';
$adminActive = 'dashboard';
$adminPageTitle = 'Dashboard';
$adminBreadcrumb = 'Inicio / Dashboard';
$adminHeadAction = '<a class="btn btn-primary btn-sm" href="' . '/taquilla/index.php' . '">+ Nueva venta</a>';
require __DIR__ . '/../includes/admin-shell-start.php';
?>
<div class="bento-top">
  <div>
    <article class="admin-card">
      <p class="muted">Ventas del Mes</p>
      <div class="kpi-value" style="color:#1877BE;">$24,850.00</div>
      <p class="kpi-up">↑ 12.5% vs. mes anterior</p>
      <div class="chart-bars" aria-hidden="true" style="height:120px;">
        <div><i class="g" style="height:35%"></i>Ene</div><div><i class="g" style="height:45%"></i>Feb</div><div><i class="g" style="height:40%"></i>Mar</div><div><i class="g" style="height:60%"></i>Abr</div><div><i class="g" style="height:55%"></i>May</div><div><i class="g" style="height:75%"></i>Jun</div>
      </div>
    </article>
    <div class="kpi-grid-2">
      <article class="admin-card"><p class="muted">Pasajeros</p><div class="kpi-value">1,284</div><p class="kpi-up">↑ 8.2%</p></article>
      <article class="admin-card"><p class="muted">Reservas</p><div class="kpi-value">342</div><p class="kpi-down">↓ 2.1%</p></article>
    </div>
  </div>
  <article class="admin-card">
    <p class="muted">Ocupación y Ventas Mensuales</p>
    <h2 style="font-size:1.15rem;margin-top:.25rem;">Clase General vs. Clase VIP</h2>
    <div class="chart-bars" aria-label="Gráfico mensual">
      <?php foreach ([['Ene',50,30],['Feb',60,35],['Mar',45,28],['Abr',75,45],['May',65,40],['Jun',85,55],['Jul',70,42],['Ago',80,50],['Sep',72,46],['Oct',90,60],['Nov',78,52],['Dic',95,65]] as $m): ?>
        <div><div style="display:flex;gap:3px;align-items:flex-end;height:140px;width:100%;"><i class="g" style="height:<?= $m[1] ?>%"></i><i class="v" style="height:<?= $m[2] ?>%"></i></div><?= e($m[0]) ?></div>
      <?php endforeach; ?>
    </div>
  </article>
</div>

<div class="bento-bottom">
  <article class="admin-card">
    <div style="display:flex;justify-content:space-between;gap:1rem;align-items:flex-start;margin-bottom:1rem;">
      <div><h2 style="font-size:1.2rem;">Próximos viajes y reservas</h2><p class="muted">Operación reciente de rutas y taquilla</p></div>
      <a class="btn btn-primary btn-sm" href="<?= e(base_url('taquilla/index.php')) ?>">+ Nueva venta</a>
    </div>
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>RUTA / PASAJERO</th><th>TIPO</th><th>OCUPACIÓN</th><th>ESTADO</th><th></th></tr></thead>
        <tbody>
          <tr><td>Puerto La Cruz → Caracas<br><span class="muted">Ana Pérez</span></td><td>Nacional</td><td><div class="progress"><span style="width:78%"></span></div><span class="muted">78%</span></td><td><span class="status-pill status-ok">Confirmada</span></td><td>⋮</td></tr>
          <tr><td>Caracas → Bogotá<br><span class="muted">Luis Rojas</span></td><td>Internacional</td><td><div class="progress"><span style="width:45%"></span></div><span class="muted">45%</span></td><td><span class="status-pill status-warn">Pendiente 24h</span></td><td>⋮</td></tr>
          <tr><td>Valencia → Puerto Ordaz<br><span class="muted">María Díaz</span></td><td>Nacional</td><td><div class="progress"><span style="width:92%"></span></div><span class="muted">92%</span></td><td><span class="status-pill status-ok">Confirmada</span></td><td>⋮</td></tr>
        </tbody>
      </table>
    </div>
  </article>
  <div style="display:grid;gap:20px;">
    <article class="admin-card kpi-solid blue"><p class="muted">Ocupación promedio</p><div class="kpi-value">74%</div><p class="muted">Usuarios activos en rutas</p></article>
    <article class="admin-card kpi-solid orange"><p class="muted">Reservas pendientes &lt; 24h</p><div class="kpi-value">18</div><p class="muted">Requieren seguimiento</p></article>
    <article class="admin-card kpi-solid cyan"><p class="muted">Equipaje y servicios</p><div class="kpi-value">$1,240</div><p class="muted">Ingresos adicionales del mes</p></article>
  </div>
</div>
<?php require __DIR__ . '/../includes/admin-shell-end.php'; ?>
