<?php
declare(strict_types=1);
require __DIR__ . '/config/auth.php';

if (usuario_actual()) {
    header('Location: ' . url('index.php'));
    exit;
}

$error = null;
$usuario = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = param_texto($_POST, 'usuario');
    if (!csrf_valido(param_texto($_POST, 'csrf'))) {
        $error = 'La sesión expiró. Vuelve a intentarlo.';
    } else {
        $error = intentar_login($usuario, param_texto($_POST, 'clave'));
        if ($error === null) {
            header('Location: ' . url('index.php'));
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ingresar · Crehana Incidencias</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<main class="login-page">
  <div class="login-card">
    <div class="login-inner">
      <div class="brand" style="margin:0">
        <span class="brand-logo">c</span>
        <span class="brand-text"><small>Auditoría de TI</small><strong>Crehana</strong></span>
      </div>
      <h1>Gestión de incidencias</h1>
      <p>Ingresa con tu usuario para ver el tablero.</p>
      <?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= e(url('login.php')) ?>" autocomplete="on">
        <?= csrf_campo() ?>
        <div class="field">
          <label for="usuario">Usuario</label>
          <input id="usuario" name="usuario" type="text" value="<?= e($usuario) ?>" required autofocus autocomplete="username">
        </div>
        <div class="field">
          <label for="clave">Contraseña</label>
          <input id="clave" name="clave" type="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-dark" type="submit" style="width:100%;justify-content:center;padding:11px">Ingresar</button>
      </form>
    </div>
    <div class="login-foot">Trabajo académico · datos supuestos</div>
  </div>
</main>
</body>
</html>
