<?php
/**
 * Conexion PDO a MySQL. Las credenciales viven en config/credenciales.php,
 * que no se sube al control de versiones (ver credenciales.ejemplo.php).
 */
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $archivo = __DIR__ . '/credenciales.php';
    if (!is_file($archivo)) {
        error_bd('Falta el archivo config/credenciales.php. Cópialo desde credenciales.ejemplo.php y completa los datos de tu base.');
    }
    $cred = require $archivo;
    if (is_array($cred)) {
        // Quita espacios accidentales al copiar y pegar desde el panel del hosting
        foreach (['host', 'base', 'usuario'] as $k) {
            if (isset($cred[$k])) {
                $cred[$k] = trim((string) $cred[$k]);
            }
        }
    }
    if (!is_array($cred) || empty($cred['host']) || empty($cred['base']) || !isset($cred['usuario'])) {
        error_bd('El archivo config/credenciales.php está incompleto: revisa host, base, usuario y clave.');
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $cred['host'],
        (int) ($cred['puerto'] ?? 3306),
        $cred['base']
    );

    try {
        $pdo = new PDO($dsn, (string) $cred['usuario'], (string) ($cred['clave'] ?? ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $ex) {
        error_log('[crehana] Error de conexion: ' . $ex->getMessage());
        error_bd('No se pudo conectar con la base de datos. Verifica el host, el nombre de la base, el usuario y la clave en config/credenciales.php, y que el esquema sql/crehana.sql esté importado.');
    }
    return $pdo;
}

/** Muestra un mensaje claro en español y detiene la ejecucion (sin el error crudo). */
function error_bd(string $mensaje): void
{
    if (!headers_sent()) {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
    }
    $m = htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Base de datos no disponible</title>'
        . '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#ECECEA;font-family:system-ui,sans-serif;color:#111}'
        . '.c{max-width:460px;margin:16px;background:#fff;border:1px solid #E4E4E1;border-radius:14px;padding:28px}'
        . 'h1{font-size:18px;margin:0 0 8px}p{margin:0;color:#555;line-height:1.5;font-size:14px}</style></head>'
        . '<body><div class="c"><h1>Base de datos no disponible</h1><p>' . $m . '</p></div></body></html>';
    exit;
}
