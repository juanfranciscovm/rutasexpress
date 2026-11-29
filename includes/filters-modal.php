<?php
// Modal de filtros (WIREFRAMES 3)
$filterCounts = $filterCounts ?? ['todas'=>0,'nacional'=>0,'internacional'=>0,'especial'=>0];
$filterAction = $filterAction ?? base_url('rutas.php');
$activeTipo = $tipo ?? ($_GET['tipo'] ?? 'todas');
$qVal = $q ?? ($_GET['q'] ?? '');
$minVal = $min ?? ($_GET['min'] ?? '');
$maxVal = $max ?? ($_GET['max'] ?? '');
$totalFound = $total ?? 0;
?>
<div class="modal-backdrop" id="filters-modal" aria-hidden="true">
  <div class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="filters-title">
    <div class="modal-head">
      <h2 id="filters-title">FILTROS</h2>
      <button type="button" class="modal-close" data-close-filters aria-label="Cerrar filtros">
        <span class="material-symbols-rounded" aria-hidden="true">close</span>
      </button>
    </div>
    <form action="<?= e($filterAction) ?>" method="get">
      <input type="hidden" name="q" value="<?= e((string)$qVal) ?>">
      <div class="filter-list" role="radiogroup" aria-label="Categorías">
        <?php
        $opts = [
          'todas' => 'Ver Todas',
          'nacional' => 'Rutas Nacionales',
          'internacional' => 'Rutas Internacionales',
          'especial' => 'Servicios especiales',
        ];
        foreach ($opts as $val => $label):
          $active = $activeTipo === $val;
        ?>
          <label class="filter-option <?= $active ? 'is-active' : '' ?>">
            <span><input type="radio" name="tipo" value="<?= e($val) ?>" <?= $active ? 'checked' : '' ?> style="position:absolute;opacity:0;"> <?= e($label) ?></span>
            <span class="filter-count"><?= (int)($filterCounts[$val] ?? 0) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <div class="filter-group">
        <label for="filter-min">Rango de precio</label>
        <div class="price-inputs">
          <input id="filter-min" type="number" name="min" min="0" step="1" placeholder="$ mín" value="<?= e((string)$minVal) ?>">
          <span aria-hidden="true">—</span>
          <input id="filter-max" type="number" name="max" min="0" step="1" placeholder="$ máx" value="<?= e((string)$maxVal) ?>">
        </div>
      </div>
      <div class="filter-footer">
        <p class="filter-result-count"><span data-filter-count><?= (int)$totalFound ?></span> rutas encontradas</p>
        <button type="submit" class="btn btn-primary" style="width:100%;">Aplicar filtros</button>
      </div>
    </form>
  </div>
</div>
