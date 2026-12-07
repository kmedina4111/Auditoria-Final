<?php
declare(strict_types=1);
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/filtros.php';
requiere_login();

$todas = datos_incidencias();
$f     = filtros_leer();
$filas = filtros_aplicar($todas, $f);

layout_inicio('Registro de incidencias', 'incidencias', ['Registro de incidencias']);
?>
<section class="page-head">
  <div>
    <h1>Registro de incidencias</h1>
    <p>Quién reportó, en qué área, cuándo y con qué síntomas (T1 del instrumento).</p>
  </div>
  <div class="actions">
    <a class="btn btn-dark" href="<?= e(url('exportar.php?' . http_build_query(array_filter($f, fn($v) => $v !== '')))) ?>"><?= icono('descargar') ?>Exportar CSV</a>
  </div>
</section>

<section class="panel">
  <?= filtros_form($f, count($filas), count($todas), 'incidencias.php') ?>
  <div class="panel-body flush">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Código</th><th>Usuario</th><th>Área</th><th>Fecha y hora</th><th>Síntomas</th><th>Nivel</th></tr></thead>
        <tbody>
        <?php foreach ($filas as $x): ?>
          <tr>
            <td class="code"><a href="<?= e(url('incidencia.php?codigo=' . urlencode($x['codigo']))) ?>"><?= e($x['codigo']) ?></a></td>
            <td class="nowrap"><?= e($x['usuario_reporta']) ?></td>
            <td><?= e($x['area']) ?></td>
            <td class="num"><?= e(formato_fecha($x['fecha_incidencia'])) ?></td>
            <td class="wrap"><?= e($x['sintomas']) ?></td>
            <td><?= pastilla_nivel($x['nivel'], $x['color_fondo']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$filas): ?><tr><td colspan="6" class="empty">No hay incidencias con esos filtros.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php layout_fin();
