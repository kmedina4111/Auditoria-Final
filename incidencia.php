<?php
declare(strict_types=1);
require __DIR__ . '/includes/layout.php';
requiere_login();

$codigo = param_texto($_GET, 'codigo');
$x = null;
foreach (datos_incidencias() as $f) {
    if ($f['codigo'] === $codigo) { $x = $f; break; }
}
if (!$x) {
    http_response_code(404);
}

layout_inicio($x ? $x['codigo'] : 'Incidencia no encontrada', 'incidencias', ['Registro de incidencias', $x['codigo'] ?? 'No encontrada']);
?>
<?php if (!$x): ?>
  <section class="panel"><div class="panel-body empty">No existe la incidencia «<?= e($codigo) ?>». <a class="btn" href="<?= e(url('incidencias.php')) ?>">Volver al registro</a></div></section>
<?php else: ?>
<section class="page-head">
  <div>
    <h1><?= e($x['incidencia']) ?></h1>
    <p><span class="tag"><?= e($x['codigo']) ?></span> &nbsp;<?= e($x['riesgo_codigo'] . ' · ' . $x['riesgo_nombre']) ?></p>
  </div>
  <div class="actions">
    <?= pastilla_nivel($x['nivel'], $x['color_fondo'], $x['puntaje']) ?>
    <a class="btn" href="<?= e(url('incidencias.php')) ?>"><?= icono('atras', 14) ?>Volver</a>
  </div>
</section>

<section class="detail">
  <article class="panel">
    <div class="panel-head"><span class="label">Registro y gestión</span></div>
    <div class="panel-body">
      <dl class="kv">
        <dt>Reportado por</dt><dd><?= e($x['usuario_reporta']) ?></dd>
        <dt>Área</dt><dd><?= e($x['area']) ?></dd>
        <dt>Síntomas</dt><dd><?= e($x['sintomas']) ?></dd>
        <dt>Impacto</dt><dd><?= e($x['impacto_etiqueta']) ?> <span class="tag"><?= $x['impacto'] ?></span></dd>
        <dt>Urgencia</dt><dd><?= e($x['urgencia_etiqueta']) ?> <span class="tag"><?= $x['urgencia'] ?></span></dd>
        <dt>Categoría</dt><dd><?= e($x['categoria']) ?></dd>
        <dt>Responsable</dt><dd><?= e($x['responsable']) ?></dd>
        <dt>Actividad de resolución</dt><dd><?= e($x['actividad_resolucion'] ?? '—') ?></dd>
      </dl>
    </div>
  </article>
  <article class="panel">
    <div class="panel-head"><span class="label">Línea de tiempo</span></div>
    <div class="panel-body">
      <ol class="timeline">
        <li><div><b>Incidencia</b><span><?= e(formato_fecha($x['fecha_incidencia'])) ?></span></div></li>
        <li class="<?= $x['fecha_resolucion'] ? '' : 'soft' ?>"><div><b>Resolución</b><span><?= e(formato_fecha($x['fecha_resolucion'])) ?> · <?= e(formato_duracion($x['minutos_resolucion'])) ?></span></div></li>
        <li class="<?= $x['fecha_cierre'] ? '' : 'soft' ?>"><div><b>Cierre</b><span><?= e(formato_fecha($x['fecha_cierre'])) ?> · total <?= e(formato_duracion($x['duracion'])) ?></span></div></li>
      </ol>
    </div>
  </article>
</section>
<?php endif; ?>
<?php layout_fin();
