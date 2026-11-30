<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/config/auth.php';
require_login();
$user = current_user();
$feedback=''; $feedbackType='success';

if (!isset($_SESSION['payment_methods'])) {
    $_SESSION['payment_methods'] = [
        ['id'=>'pm1','type'=>'Tarjeta','masked'=>'•••• •••• •••• 4242','preferred'=>true],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $feedback='Sesión expirada.'; $feedbackType='error'; }
    else {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'add') {
            $type = (string)($_POST['type'] ?? 'Tarjeta');
            $last4 = preg_replace('/\D/','',(string)($_POST['last4'] ?? ''));
            if (!in_array($type,['Tarjeta','PayPal'],true) || strlen($last4) < 4) { $feedback='Ingresa un método válido (últimos 4 dígitos o referencia).'; $feedbackType='error'; }
            else {
                $last4 = substr($last4,-4);
                $_SESSION['payment_methods'][] = ['id'=>'pm'.bin2hex(random_bytes(4)),'type'=>$type,'masked'=> $type==='PayPal' ? "Cuenta digital •••• {$last4}" : "•••• •••• •••• {$last4}", 'preferred'=>empty($_SESSION['payment_methods'])];
                $feedback='Método de pago agregado.';
            }
        } elseif ($action === 'prefer') {
            $id = (string)($_POST['id'] ?? '');
            foreach ($_SESSION['payment_methods'] as &$pm) $pm['preferred'] = $pm['id'] === $id;
            unset($pm); $feedback='Método preferido actualizado.';
        } elseif ($action === 'delete') {
            $id = (string)($_POST['id'] ?? '');
            $_SESSION['payment_methods'] = array_values(array_filter($_SESSION['payment_methods'], fn($pm)=>$pm['id']!==$id));
            if (!array_filter($_SESSION['payment_methods'], fn($pm)=>$pm['preferred']) && !empty($_SESSION['payment_methods'])) $_SESSION['payment_methods'][0]['preferred']=true;
            $feedback='Método eliminado.';
        }
    }
}

$pageTitle = 'Métodos de pago | Rutas Express';
$bodyClass = 'page-account';
$extraCss = ['assets/css/pages/public.css', 'assets/css/pages/account.css'];
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
?>
<main id="contenido" class="site-main">
  <div class="container account-layout">
    <?php $accountActive='pagos'; require __DIR__ . '/includes/account-sidebar.php'; ?>
    <section class="account-main card">
      <div class="account-head"><div><h1>Métodos de pago</h1><p class="muted">Gestiona tus métodos guardados y el preferido.</p></div></div>
      <?php if ($feedback): ?><div class="form-feedback <?= e($feedbackType) ?>" role="status"><?= e($feedback) ?></div><?php endif; ?>

      <div class="security-block">
        <?php foreach ($_SESSION['payment_methods'] as $pm): ?>
          <div class="security-row">
            <div><strong><?= e($pm['masked']) ?></strong><p class="muted"><?= e($pm['type']) ?> <?= $pm['preferred'] ? '· Preferido' : '' ?></p></div>
            <div class="account-actions">
              <?php if (!$pm['preferred']): ?>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="prefer"><input type="hidden" name="id" value="<?= e($pm['id']) ?>"><button class="btn btn-ghost btn-sm" type="submit">Hacer preferido</button></form>
              <?php endif; ?>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($pm['id']) ?>"><button class="btn btn-ghost btn-sm" type="submit">Eliminar</button></form>
            </div>
          </div>
        <?php endforeach; ?>
        <?php if (empty($_SESSION['payment_methods'])): ?><p class="muted">No tienes métodos guardados.</p><?php endif; ?>
      </div>

      <div class="security-block">
        <h2>+ Agregar método</h2>
        <form method="post" class="form-stack"><?= csrf_field() ?><input type="hidden" name="action" value="add">
          <div class="form-row">
            <div class="field"><label for="type">Tipo</label><select id="type" name="type"><option value="Tarjeta">Tarjeta</option><option value="PayPal">Cuenta digital</option></select></div>
            <div class="field"><label for="last4">Últimos 4 dígitos / referencia</label><input id="last4" name="last4" inputmode="numeric" maxlength="4" required placeholder="4242"></div>
          </div>
          <div><button class="btn btn-primary btn-sm" type="submit">Agregar método</button></div>
        </form>
      </div>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
