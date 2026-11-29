<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/config/booking.php';
booking_ensure_session();

$id = (int) ($_GET['id'] ?? 0);
$catalog = [
    1 => ['id'=>1,'origen'=>'Puerto La Cruz','destino'=>'Caracas','duracion'=>'5 h aprox.','precio'=>25.00,'tipo'=>'nacional','salida'=>'06:30 AM','llegada'=>'11:30 AM','descripcion'=>'Servicio diurno con paradas programadas para descanso y alimentación.'],
    2 => ['id'=>2,'origen'=>'Caracas','destino'=>'Maracaibo','duracion'=>'10 h aprox.','precio'=>45.00,'tipo'=>'nacional','salida'=>'08:00 PM','llegada'=>'06:00 AM','descripcion'=>'Servicio nocturno con cabina climatizada y asientos reclinables.'],
    3 => ['id'=>3,'origen'=>'Valencia','destino'=>'Puerto Ordaz','duracion'=>'9 h aprox.','precio'=>38.00,'tipo'=>'nacional','salida'=>'07:00 AM','llegada'=>'04:00 PM','descripcion'=>'Ruta ejecutiva con comodidad para larga distancia.'],
    4 => ['id'=>4,'origen'=>'Caracas','destino'=>'Bogotá','duracion'=>'Ruta internacional','precio'=>120.00,'tipo'=>'internacional','salida'=>'05:00 AM','llegada'=>'Según itinerario','descripcion'=>'Ruta internacional con control documental. Se exige pasaporte vigente.'],
];

$route = $catalog[$id] ?? null;
try {
    require __DIR__ . '/config/puente.php';
    $stmt = $pdo->prepare("SELECT id_ruta, origen, destino, duracion_estimada, descripcion_ruta, precio_base, es_internacional FROM rutas WHERE id_ruta = ? LIMIT 1");
    $stmt->execute([$id]);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($r) {
        $route = [
            'id'=>(int)$r['id_ruta'],
            'origen'=>$r['origen'],
            'destino'=>$r['destino'],
            'duracion'=>$r['duracion_estimada'] ?: 'Duración estimada',
            'precio'=>(float)$r['precio_base'],
            'tipo'=>((int)$r['es_internacional']===1)?'internacional':'nacional',
            'salida'=>'Por programar',
            'llegada'=>'Por programar',
            'descripcion'=>$r['descripcion_ruta'] ?: 'Viaje cómodo y seguro con Rutas Express.',
        ];
    }
} catch (Throwable $e) {}

if (!$route) {
    http_response_code(404);
    $pageTitle = 'Ruta no encontrada | Rutas Express';
    $extraCss = ['assets/css/pages/public.css'];
    require_once __DIR__ . '/includes/head.php';
    require_once __DIR__ . '/includes/header.php';
    echo '<main id="contenido" class="site-main placeholder-page"><div class="container"><div class="placeholder-card card"><p class="eyebrow">Catálogo</p><h1>Ruta no encontrada</h1><p>La ruta solicitada no está disponible.</p><a class="btn btn-primary" href="' . e(base_url('rutas.php')) . '">Ver rutas</a></div></div></main>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $route['origen'] . ' - ' . $route['destino'] . ' | Rutas Express';
$pageDescription = 'Detalle de ruta ' . $route['origen'] . ' a ' . $route['destino'] . ' con Rutas Express.';
$bodyClass = 'page-route-detail';
$extraCss = ['assets/css/pages/public.css', 'assets/css/pages/booking.css'];
$related = array_values(array_filter($catalog, fn($r) => $r['id'] !== $route['id']));
$related = array_slice($related, 0, 4);

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <section class="detail-hero">
    <div class="container detail-grid">
      <div class="detail-media">
        <img src="<?= e(base_url('assets/bus.png')) ?>" alt="Autobús Marcopolo G8 de Rutas Express">
      </div>
      <div class="detail-info">
        <p class="eyebrow"><?= $route['tipo'] === 'internacional' ? 'Ruta internacional' : 'Ruta nacional' ?></p>
        <h1><?= e($route['origen']) ?> → <?= e($route['destino']) ?></h1>
        <p class="detail-price">$<?= e(number_format((float)$route['precio'], 2)) ?></p>
        <ul class="detail-meta">
          <li>Duración estimada: <?= e($route['duracion']) ?></li>
          <li>Salida referencial: <?= e($route['salida']) ?> · Llegada: <?= e($route['llegada']) ?></li>
          <li>Unidad: Marcopolo G8 Paradiso 1800 DD con aire acondicionado.</li>
          <li>Documento requerido: <?= $route['tipo'] === 'internacional' ? 'Pasaporte vigente.' : 'Cédula o DNI, y pasaporte para viajes internacionales.' ?></li>
        </ul>
        <div>
          <a class="btn btn-primary" href="<?= e(base_url('ruta-detalle.php?id=' . urlencode((string)$route['id']) . '&reservar=1#seat-modal')) ?>">Reservar</a>
        </div>
      </div>
    </div>
  </section>

  <section class="section">
    <div class="container">
      <div class="detail-description">
        <h2>Descripción</h2>
        <p><?= e($route['descripcion']) ?> En Rutas Express priorizamos tu comodidad: la unidad cuenta con climatización, asientos reclinables y atención durante el trayecto.</p>
        <p><strong>Paradas y alimentación:</strong> se realizan paradas programadas para comida y descanso. No se vende comida a bordo del autobús.</p>
        <p><strong>Equipaje:</strong> puedes declarar el peso de tu equipaje durante la reserva; el costo adicional se calcula por kilogramo según la tarifa configurada.</p>
        <p><strong>Reglas de reserva:</strong> puedes reservar desde 20 días antes de la salida. Si el viaje es en más de 24 horas, puedes reservar y pagar luego; el pago debe completarse al menos 24 horas antes o la reserva expira. Puedes cancelar hasta 4 horas antes de la salida con una comisión del 10%.</p>
      </div>

      <div class="related-section">
        <div class="related-head">
          <h2>También te puede gustar</h2>
        </div>
        <div class="card-grid-4">
          <?php foreach ($related as $route): ?><?php require __DIR__ . '/includes/route-card.php'; ?><?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>
</main>
<?php if (isset($_GET['reservar'])) { require __DIR__ . '/includes/seat-modal.php'; } ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
