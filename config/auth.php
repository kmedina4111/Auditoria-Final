<?php
/**
 * Autenticacion: sesion segura, token CSRF y login contra la tabla usuarios.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('crehana_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL === '' ? '/' : BASE_URL . '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

const LOGIN_MAX_INTENTOS = 5;
const LOGIN_BLOQUEO_SEG  = 300;

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valido(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function usuario_actual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function requiere_login(): void
{
    if (!usuario_actual()) {
        header('Location: ' . url('login.php'));
        exit;
    }
}

/**
 * Valida usuario y clave contra la tabla usuarios con password_verify.
 * Devuelve null si el ingreso es correcto o un mensaje de error.
 */
function intentar_login(string $usuario, string $clave): ?string
{
    $bloqueo = $_SESSION['login_bloqueo'] ?? 0;
    if ($bloqueo > time()) {
        return 'Demasiados intentos. Espera ' . (int) ceil(($bloqueo - time()) / 60) . ' min y vuelve a intentarlo.';
    }

    $usuario = trim($usuario);
    $fila = null;
    if ($usuario !== '' && $clave !== '') {
        $st = db()->prepare('SELECT id, usuario, nombre, rol, password_hash FROM usuarios WHERE usuario = ? AND activo = ? LIMIT 1');
        $st->execute([$usuario, 1]);
        $fila = $st->fetch() ?: null;
    }

    if (!$fila || !password_verify($clave, $fila['password_hash'])) {
        $_SESSION['login_fallos'] = ($_SESSION['login_fallos'] ?? 0) + 1;
        if ($_SESSION['login_fallos'] >= LOGIN_MAX_INTENTOS) {
            $_SESSION['login_bloqueo'] = time() + LOGIN_BLOQUEO_SEG;
            $_SESSION['login_fallos']  = 0;
        }
        return 'Usuario o contraseña incorrectos.';
    }

    if (password_needs_rehash($fila['password_hash'], PASSWORD_DEFAULT)) {
        $st = db()->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?');
        $st->execute([password_hash($clave, PASSWORD_DEFAULT), $fila['id']]);
    }

    session_regenerate_id(true);
    unset($_SESSION['login_fallos'], $_SESSION['login_bloqueo']);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    $_SESSION['usuario'] = [
        'id'      => (int) $fila['id'],
        'usuario' => $fila['usuario'],
        'nombre'  => $fila['nombre'],
        'rol'     => $fila['rol'],
    ];
    return null;
}

function cerrar_sesion(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
