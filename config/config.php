<?php
/**
 * Configuracion general. BASE_URL se calcula sola para que las rutas funcionen
 * igual en php -S, en MAMP/XAMPP (subcarpeta) y en InfinityFree (htdocs).
 */
declare(strict_types=1);

date_default_timezone_set('America/Lima');
mb_internal_encoding('UTF-8');

if (!defined('BASE_URL')) {
    $raizApp  = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    $raizDoc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $base     = '';
    if ($raizDoc !== '' && stripos($raizApp, $raizDoc) === 0) {
        $base = substr($raizApp, strlen($raizDoc));
    } else {
        // Respaldo: deduce la carpeta a partir del script que se esta ejecutando.
        $script   = str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $relativo = ltrim(substr($script, strlen($raizApp)), '/');
        $nombre   = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        if ($relativo !== '' && substr($nombre, -strlen($relativo)) === $relativo) {
            $base = substr($nombre, 0, -strlen($relativo));
        }
    }
    define('BASE_URL', rtrim($base, '/'));
}

define('APP_NOMBRE', 'Crehana · Incidencias TI');

/** Construye una URL absoluta dentro de la aplicacion. */
function url(string $ruta = ''): string
{
    return BASE_URL . '/' . ltrim($ruta, '/');
}

/** Lee un parametro de texto de $_GET/$_POST; ignora arreglos u otros tipos manipulados. */
function param_texto(array $origen, string $clave): string
{
    $v = $origen[$clave] ?? '';
    return is_string($v) ? $v : '';
}

/** Escapa texto para HTML. */
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
