<?php
declare(strict_types=1);
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/filtros.php';
requiere_login();

$todas   = datos_incidencias();
$f       = filtros_leer();
$filas   = filtros_aplicar($todas, $f);
$r       = resumen();
$niveles = datos_matriz()['niveles'];

layout_inicio('Priorización', 'priorizacion', ['Priorización']);
?>
<section class="page-head">
  <div>
    <h1>Priorización de incidencias</h1>
    <p>El nivel se calcula cruzando impacto y urgencia en la matriz PMBOK; el número es impacto × urgencia (T2).</p>
  </div>
  <div class="actions"><a class="btn" href="<?= e(url('matriz.php')) ?>"><?= icono('matriz') ?>Ver matriz</a></div>
</section>

<section class="kpis">
  <?php foreach ($niveles as $nv => $info): ?>
    <a class="kpi" href="<?= e(url('priorizacion.php?nivel=' . urlencode($nv))) ?>">
      <div class="kpi-body">
        <div><div class="label"><?= e($nv) ?></div><div class="kpi-value"><?= (int) ($r['por_nivel'][$nv] ?? 0) ?> <small>incidencias</small></div></div>
        <span class="dot" style="width:14px;height:14px;background:<?= e($info['color_fondo']) ?>"></span>
      </div>
      <div class="kpi-foot"><span><?= e($info['descripcion']) ?></span></div>
    </a>
  <?php endforeach; ?>
</section>

<section class="panel">
  <?= filtros_form($f, count($filas), count($todas), 'priorizacion.php') ?>
  <div class="panel-body flush">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Código</th><th>Incidencia</th><th>Impacto</th><th>Urgencia</th><th>Nivel de prioridad</th></tr></thead>
        <tbody>
        <?php foreach ($filas as $x): ?>
          <tr>
            <td class="code"><a href="<?= e(url('incidencia.php?codigo=' . urlencode($x['codigo']))) ?>"><?= e($x['codigo']) ?></a></td>
            <td><?= e($x['incidencia']) ?><span class="t2"><?= e($x['riesgo_codigo'] . ' · ' . $x['riesgo_nombre']) ?></span></td>
            <td class="nowrap"><?= e($x['impacto_etiqueta']) ?> <span class="tag"><?= $x['impacto'] ?></span></td>
            <td class="nowrap"><?= e($x['urgencia_etiqueta']) ?> <span class="tag"><?= $x['urgencia'] ?></span></td>
            <td><?= pastilla_nivel($x['nivel'], $x['color_fondo'], $x['puntaje']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$filas): ?><tr><td colspan="5" class="empty">No hay incidencias con esos filtros.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php layout_fin();
