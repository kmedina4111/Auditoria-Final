<?php
declare(strict_types=1);
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/filtros.php';
requiere_login();

$todas = datos_incidencias();
$f     = filtros_leer();
$filas = filtros_aplicar($todas, $f);

// Tiempos por responsable
$resp = [];
foreach ($todas as $x) {
    $k = $x['responsable'];
    $resp[$k]['n'] = ($resp[$k]['n'] ?? 0) + 1;
    $resp[$k]['res'] = ($resp[$k]['res'] ?? 0) + (int) $x['minutos_resolucion'];
    $resp[$k]['dur'] = ($resp[$k]['dur'] ?? 0) + (int) $x['duracion'];
    $resp[$k]['cat'] = $x['categoria'];
}
uasort($resp, fn($a, $b) => $b['n'] <=> $a['n']);

layout_inicio('Gestión y resolución', 'gestion', ['Gestión y resolución']);
?>
<section class="page-head">
  <div>
    <h1>Gestión y resolución</h1>
    <p>Categoría, responsable, actividad de resolución y tiempos hasta la resolución y el cierre (T3).</p>
  </div>
</section>

<section class="panel">
  <div class="panel-head"><span class="label">Tiempos por responsable <?= icono('info', 14) ?></span></div>
  <div class="panel-body flush">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Responsable</th><th>Categoría</th><th>Incidencias</th><th>Resolución media</th><th>Cierre medio</th></tr></thead>
        <tbody>
        <?php foreach ($resp as $nombre => $x): ?>
          <tr>
            <td class="nowrap"><?= e($nombre) ?></td>
            <td><?= e($x['cat']) ?></td>
            <td class="num"><?= $x['n'] ?></td>
            <td class="num"><?= e(formato_duracion($x['res'] / $x['n'])) ?></td>
            <td class="num"><?= e(formato_duracion($x['dur'] / $x['n'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<section class="panel">
  <?= filtros_form($f, count($filas), count($todas), 'gestion.php') ?>
  <div class="panel-body flush">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Código</th><th>Categoría / responsable</th><th>Fecha incidencia</th><th>Resolución</th><th>Cierre</th><th>Actividad de resolución</th></tr></thead>
        <tbody>
        <?php foreach ($filas as $x): ?>
          <tr>
            <td class="code"><a href="<?= e(url('incidencia.php?codigo=' . urlencode($x['codigo']))) ?>"><?= e($x['codigo']) ?></a><span class="t2"><?= pastilla_nivel($x['nivel'], $x['color_fondo']) ?></span></td>
            <td class="nowrap"><?= e($x['categoria']) ?><span class="t2"><?= e($x['responsable']) ?></span></td>
            <td class="num"><?= e(formato_fecha($x['fecha_incidencia'])) ?></td>
            <td class="num"><?= e(formato_fecha($x['fecha_resolucion'])) ?><span class="t2"><?= e(formato_duracion($x['minutos_resolucion'])) ?></span></td>
            <td class="num"><?= e(formato_fecha($x['fecha_cierre'])) ?><span class="t2"><?= e(formato_duracion($x['duracion'])) ?></span></td>
            <td class="wrap"><?= e($x['actividad_resolucion']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$filas): ?><tr><td colspan="6" class="empty">No hay incidencias con esos filtros.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php layout_fin();
