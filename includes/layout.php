<?php
/**
 * Estructura comun de las paginas: barra lateral, cabecera y pie.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/datos.php';

/** Iconos de linea (SVG en linea, sin dependencias externas). */
function icono(string $nombre, int $t = 16): string
{
    static $p = [
        'tablero'   => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'alerta'    => '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'lista'     => '<path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/>',
        'niveles'   => '<path d="M3 20h18"/><rect x="5" y="11" width="3" height="9"/><rect x="10.5" y="6" width="3" height="14"/><rect x="16" y="3" width="3" height="17"/>',
        'matriz'    => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'gestion'   => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4 12 14.01l-3-3"/>',
        'escudo'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'buscar'    => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.35-4.35"/>',
        'descargar' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
        'calendario'=> '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
        'salir'     => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'derecha'   => '<path d="m9 18 6-6-6-6"/>',
        'abajo'     => '<path d="m6 9 6 6 6-6"/>',
        'info'      => '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
        'menu'      => '<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>',
        'reloj'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'chispa'    => '<path d="M12 3v4"/><path d="M12 17v4"/><path d="M3 12h4"/><path d="M17 12h4"/><path d="m5.6 5.6 2.8 2.8"/><path d="m15.6 15.6 2.8 2.8"/><path d="m5.6 18.4 2.8-2.8"/><path d="m15.6 8.4 2.8-2.8"/>',
        'mas'       => '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
        'usuario'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'flecha'    => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
        'atras'     => '<path d="M19 12H5"/><path d="m11 18-6-6 6-6"/>',
        'filtro'    => '<path d="M3 5h18"/><path d="M6 12h12"/><path d="M10 19h4"/>',
    ];
    return '<svg class="ico" width="' . $t . '" height="' . $t . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($p[$nombre] ?? '') . '</svg>';
}

/** Etiqueta de nivel: punto de color (rojo, amarillo o verde) + nombre. */
function pastilla_nivel(string $nivel, string $color, ?int $puntaje = null): string
{
    return '<span class="pill"><span class="dot" style="background:' . e($color) . '"></span>'
        . e($nivel) . ($puntaje !== null ? ' <span class="pill-num">' . $puntaje . '</span>' : '') . '</span>';
}

function iniciales(string $nombre): string
{
    $partes = preg_split('/\s+/', trim($nombre)) ?: [];
    $ini = '';
    foreach (array_slice($partes, 0, 2) as $p) {
        $ini .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $ini;
}

function layout_inicio(string $titulo, string $activo, array $migas = []): void
{
    $u = usuario_actual();
    $menu = [
        'Principal' => [
            'tablero'     => ['index.php', 'Tablero', 'tablero'],
            'incidencias' => ['incidencias.php', 'Registro de incidencias', 'lista'],
        ],
        'Análisis' => [
            'priorizacion' => ['priorizacion.php', 'Priorización', 'niveles'],
            'gestion'      => ['gestion.php', 'Gestión y resolución', 'gestion'],
            'matriz'       => ['matriz.php', 'Matriz PMBOK', 'matriz'],
            'riesgos'      => ['riesgos.php', 'Riesgos', 'escudo'],
        ],
    ];
    ?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · Crehana Incidencias</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<div class="app">
  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <span class="brand-logo">c</span>
      <span class="brand-text"><small>Auditoría de TI</small><strong>Crehana</strong></span>
    </div>
    <nav>
      <?php foreach ($menu as $seccion => $items): ?>
        <p class="nav-title"><?= e($seccion) ?></p>
        <?php foreach ($items as $clave => [$href, $texto, $ico]): ?>
          <a class="nav-link<?= $clave === $activo ? ' active' : '' ?>" href="<?= e(url($href)) ?>"><?= icono($ico) ?><span><?= e($texto) ?></span></a>
        <?php endforeach; ?>
      <?php endforeach; ?>
      <p class="nav-title">Datos</p>
      <a class="nav-link" href="<?= e(url('exportar.php')) ?>"><?= icono('descargar') ?><span>Exportar CSV</span></a>
    </nav>
    <div class="user-card">
      <span class="avatar"><?= e(iniciales($u['nombre'] ?? '')) ?></span>
      <span class="user-text"><strong><?= e($u['nombre'] ?? '') ?></strong><small><?= e(ucfirst($u['rol'] ?? '')) ?></small></span>
      <form method="post" action="<?= e(url('logout.php')) ?>">
        <?= csrf_campo() ?>
        <button class="icon-btn" type="submit" title="Cerrar sesión" aria-label="Cerrar sesión"><?= icono('salir') ?></button>
      </form>
    </div>
  </aside>
  <div class="scrim" id="scrim"></div>
  <main class="main">
    <header class="topbar">
      <button class="icon-btn menu-btn" id="menuBtn" type="button" aria-label="Abrir menú"><?= icono('menu') ?></button>
      <nav class="crumbs">
        <a href="<?= e(url('index.php')) ?>">Tablero</a>
        <?php foreach ($migas as $m): ?><span class="sep"><?= icono('derecha', 14) ?></span><span><?= e($m) ?></span><?php endforeach; ?>
      </nav>
      <form class="search" method="get" action="<?= e(url('incidencias.php')) ?>" role="search">
        <?= icono('buscar') ?>
        <input type="search" name="q" placeholder="Buscar incidencias…" value="<?= e($activo === 'incidencias' ? param_texto($_GET, 'q') : '') ?>" aria-label="Buscar incidencias">
        <kbd>/</kbd>
      </form>
    </header>
    <div class="content">
<?php
}

function layout_fin(): void
{
    ?>
    </div>
  </main>
</div>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
<?php
}
