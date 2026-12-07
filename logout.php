<?php
declare(strict_types=1);
require __DIR__ . '/config/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido(param_texto($_POST, 'csrf'))) {
    cerrar_sesion();
}
header('Location: ' . url('login.php'));
exit;
