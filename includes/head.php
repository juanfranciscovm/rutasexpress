<?php
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}
$pageTitle = $pageTitle ?? APP_NAME;
$pageDescription = $pageDescription ?? 'Reserva y compra pasajes de larga distancia con Rutas Express.';
$bodyClass = $bodyClass ?? '';
?>
<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset_url('assets/img/favicon.svg')) ?>">
    <script>
      (function () {
        try {
          var stored = localStorage.getItem('re-theme');
          var theme = stored || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
          document.documentElement.setAttribute('data-theme', theme);
        } catch (e) { document.documentElement.setAttribute('data-theme', 'light'); }
      })();
    </script>
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/theme.css')) ?>">
    <?php foreach (($extraCss ?? []) as $css): ?>
        <link rel="stylesheet" href="<?= e(asset_url($css)) ?>">
    <?php endforeach; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#contenido">Saltar al contenido</a>
