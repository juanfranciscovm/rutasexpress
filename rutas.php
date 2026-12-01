<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

$pageTitle = 'Rutas disponibles | Rutas Express';
$pageDescription = 'Explora rutas nacionales e internacionales de Rutas Express y reserva tu asiento.';
$bodyClass = 'page-catalog';
$extraCss = ['assets/css/pages/public.css'];

$q = trim((string) ($_GET['q'] ?? ''));
$tipo = trim((string) ($_GET['tipo'] ?? 'todas'));
$min = $_GET['min'] ?? '';
$max = $_GET['max'] ?? '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 8;

$allRoutes = [
    ['id'=>1,'origen'=>'Puerto La Cruz','destino'=>'Caracas','duracion'=>'5 h aprox. · Diurno','precio'=>25.00,'tipo'=>'nacional','popular'=>true,'vendida'=>true],
    ['id'=>2,'origen'=>'Caracas','destino'=>'Maracaibo','duracion'=>'10 h aprox. · Nocturno','precio'=>45.00,'tipo'=>'nacional','popular'=>true,'vendida'=>true],
    ['id'=>3,'origen'=>'Valencia','destino'=>'Puerto Ordaz','duracion'=>'9 h aprox. · Ejecutivo','precio'=>38.00,'tipo'=>'nacional','popular'=>true,'vendida'=>false],
    ['id'=>4,'origen'=>'Caracas','destino'=>'Bogotá','duracion'=>'Ruta internacional · Pasaporte','precio'=>120.00,'tipo'=>'internacional','popular'=>true,'vendida'=>true],
    ['id'=>5,'origen'=>'Maturín','destino'=>'Caracas','duracion'=>'7 h aprox. · Diurno','precio'=>32.00,'tipo'=>'nacional','popular'=>false,'vendida'=>true],
    ['id'=>6,'origen'=>'Barcelona','destino'=>'Valencia','duracion'=>'6 h aprox. · Diurno','precio'=>28.00,'tipo'=>'nacional','popular'=>false,'vendida'=>false],
    ['id'=>7,'origen'=>'Maracay','destino'=>'Barquisimeto','duracion'=>'4 h aprox. · Diurno','precio'=>20.00,'tipo'=>'nacional','popular'=>false,'vendida'=>true],
    ['id'=>8,'origen'=>'Puerto La Cruz','destino'=>'Ciudad Guayana','duracion'=>'4 h aprox. · Diurno','precio'=>22.00,'tipo'=>'nacional','popular'=>false,'vendida'=>false],
    ['id'=>9,'origen'=>'Caracas','destino'=>'Cúcuta','duracion'=>'Ruta internacional · Pasaporte','precio'=>95.00,'tipo'=>'internacional','popular'=>false,'vendida'=>false],
    ['id'=>10,'origen'=>'Valencia','destino'=>'Caracas','duracion'=>'3 h aprox. · Frecuente','precio'=>15.00,'tipo'=>'nacional','popular'=>true,'vendida'=>true],
    ['id'=>11,'origen'=>'Puerto La Cruz','destino'=>'Maturín','duracion'=>'2 h aprox. · Frecuente','precio'=>12.00,'tipo'=>'nacional','popular'=>false,'vendida'=>false],
    ['id'=>12,'origen'=>'Caracas','destino'=>'Puerto La Cruz','duracion'=>'5 h aprox. · Diurno','precio'=>25.00,'tipo'=>'nacional','popular'=>false,'vendida'=>true],
];

try {
    require __DIR__ . '/config/puente.php';
    $stmt = $pdo->query("
        SELECT id_ruta, origen, destino, duracion_estimada, descripcion_ruta, precio_base, precio_vip,
               es_internacional, imagen_url, hora_salida, hora_llegada
        FROM rutas
        WHERE COALESCE(activo, 1) = 1
        ORDER BY id_ruta ASC
    ");
    $dbRoutes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $mapped = [];
    foreach ($dbRoutes as $idx => $r) {
        $mapped[] = [
            'id' => (int)$r['id_ruta'],
            'origen' => $r['origen'],
            'destino' => $r['destino'],
            'duracion' => $r['duracion_estimada'] ?: 'Duración estimada',
            'descripcion' => $r['descripcion_ruta'] ?: '',
            'precio' => (float)$r['precio_base'],
            'precio_vip' => isset($r['precio_vip']) && $r['precio_vip'] !== null ? (float)$r['precio_vip'] : ((float)$r['precio_base'] + 15.0),
            'tipo' => ((int)$r['es_internacional'] === 1) ? 'internacional' : 'nacional',
            'imagen_url' => !empty($r['imagen_url']) ? $r['imagen_url'] : 'assets/img/bus-ruta-popular.png',
            'hora_salida' => $r['hora_salida'] ?? null,
            'hora_llegada' => $r['hora_llegada'] ?? null,
            'popular' => $idx === 0,
            'vendida' => $idx === 1,
        ];
    }
    $allRoutes = $mapped;
} catch (Throwable $e) {
    // Fallback a datos demo para que la UI sea navegable sin BD.
}

$counts = [
    'todas' => count($allRoutes),
    'nacional' => count(array_filter($allRoutes, fn($r) => $r['tipo'] === 'nacional')),
    'internacional' => count(array_filter($allRoutes, fn($r) => $r['tipo'] === 'internacional')),
    'especial' => 1,
];

$filtered = array_values(array_filter($allRoutes, function ($r) use ($q, $tipo, $min, $max) {
    if ($tipo !== '' && $tipo !== 'todas' && $tipo !== 'especial' && $r['tipo'] !== $tipo) return false;
    if ($tipo === 'especial') return false;
    if ($q !== '') {
        $hay = mb_strtolower($r['origen'] . ' ' . $r['destino']);
        if (mb_strpos($hay, mb_strtolower($q)) === false) return false;
    }
    if ($min !== '' && is_numeric($min) && $r['precio'] < (float)$min) return false;
    if ($max !== '' && is_numeric($max) && $r['precio'] > (float)$max) return false;
    return true;
}));

$total = count($filtered);
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$routesPage = array_slice($filtered, $offset, $perPage);
$recommended = array_slice(array_values(array_filter($allRoutes, fn($r) => $r['popular'])), 0, 4);
$bestSellers = array_slice(array_values(array_filter($allRoutes, fn($r) => $r['vendida'])), 0, 4);

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <section class="catalog-hero">
    <div class="container">
      <div class="catalog-top">
        <h1 class="catalog-title">RUTAS<br>DISPONIBLES</h1>
        <div class="catalog-brand" aria-hidden="true">
          <span class="brand-wordmark"><span class="brand-rutas">RUTAS</span> <span class="brand-express">EXPRESS</span></span>
          <p class="slogan"><?= e(APP_SLOGAN) ?></p>
        </div>
      </div>

      <form class="search-bar" action="<?= e(base_url('rutas.php')) ?>" method="get" role="search">
        <div class="search-input-wrap">
          <span class="material-symbols-rounded" aria-hidden="true">search</span>
          <input class="search-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Busca origen o destino..." aria-label="Buscar origen o destino">
        </div>
        <input type="hidden" name="tipo" value="<?= e($tipo) ?>">
        <input type="hidden" name="min" value="<?= e((string)$min) ?>">
        <input type="hidden" name="max" value="<?= e((string)$max) ?>">
        <button class="filter-btn" type="button" data-open-filters aria-haspopup="dialog" aria-label="Abrir filtros">
          <span class="material-symbols-rounded" aria-hidden="true">tune</span>
        </button>
      </form>
    </div>
  </section>

  <section class="catalog-section">
    <div class="container">
      <div class="catalog-section-head">
        <h2>Recomendados</h2>
        <div class="carousel-arrows">
          <button class="carousel-btn" type="button" data-carousel="prev" data-carousel-target="recommended-routes" aria-label="Ver rutas recomendadas anteriores"><span class="material-symbols-rounded" aria-hidden="true">arrow_back</span></button>
          <button class="carousel-btn" type="button" data-carousel="next" data-carousel-target="recommended-routes" aria-label="Ver rutas recomendadas siguientes"><span class="material-symbols-rounded" aria-hidden="true">arrow_forward</span></button>
        </div>
      </div>
      <div class="card-grid-4" id="recommended-routes">
        <?php foreach ($recommended as $route): ?><?php require __DIR__ . '/includes/route-card.php'; ?><?php endforeach; ?>
      </div>
      <div class="dots" aria-hidden="true"><span class="dot is-active"></span><span class="dot"></span><span class="dot"></span></div>
    </div>
  </section>

  <section class="catalog-section">
    <div class="container">
      <div class="catalog-section-head">
        <h2>Más vendidos</h2>
        <div class="carousel-arrows">
          <button class="carousel-btn" type="button" data-carousel="prev" data-carousel-target="bestseller-routes" aria-label="Ver rutas más vendidas anteriores"><span class="material-symbols-rounded" aria-hidden="true">arrow_back</span></button>
          <button class="carousel-btn" type="button" data-carousel="next" data-carousel-target="bestseller-routes" aria-label="Ver rutas más vendidas siguientes"><span class="material-symbols-rounded" aria-hidden="true">arrow_forward</span></button>
        </div>
      </div>
      <div class="card-grid-4" id="bestseller-routes">
        <?php foreach ($bestSellers as $route): ?><?php require __DIR__ . '/includes/route-card.php'; ?><?php endforeach; ?>
      </div>
      <div class="dots" aria-hidden="true"><span class="dot is-active"></span><span class="dot"></span><span class="dot"></span></div>
    </div>
  </section>

  <section class="catalog-section" aria-labelledby="all-routes-title">
    <div class="container">
      <div class="catalog-section-head">
        <h2 id="all-routes-title">Todas las rutas</h2>
      </div>
      <?php if ($tipo === 'especial'): ?>
        <div class="placeholder-card card"><h3>Servicios Especiales</h3><p>La Chiva Rumbera y servicios grupales configurables se mostrarán aquí desde configuración. Contáctanos para coordinar tu servicio especial.</p><a class="btn btn-primary" href="<?= e(base_url('contacto.php')) ?>">Contactar</a></div>
      <?php elseif (!$routesPage): ?>
        <div class="placeholder-card card"><h3>No se encontraron rutas</h3><p>Prueba ajustando la búsqueda o los filtros.</p></div>
      <?php else: ?>
        <div class="card-grid-4">
          <?php foreach ($routesPage as $route): ?><?php require __DIR__ . '/includes/route-card.php'; ?><?php endforeach; ?>
        </div>
        <nav class="pagination" aria-label="Paginación de rutas">
          <?php for ($i = 1; $i <= $pages; $i++): ?>
            <?php $query = http_build_query(['q'=>$q,'tipo'=>$tipo,'min'=>$min,'max'=>$max,'page'=>$i]); ?>
            <a class="page-btn <?= $i === $page ? 'is-active' : '' ?>" href="<?= e(base_url('rutas.php?' . $query)) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
          <?php endfor; ?>
        </nav>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php
$filterCounts = $counts;
$filterAction = base_url('rutas.php');
require __DIR__ . '/includes/filters-modal.php';
require_once __DIR__ . '/includes/footer.php';
?>
