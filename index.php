<?php
declare(strict_types=1);
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/graficos.php';
requiere_login();

$r        = resumen();
$inc      = datos_incidencias();
$riesgos  = datos_riesgos();
$niveles  = datos_matriz()['niveles'];
$u        = usuario_actual();

// Series para las mini barras (por trimestre)
$trimestres = grupos_trimestrales($r['por_mes']);
$serieTotal = array_map(fn($g) => count($g['items']), $trimestres);
$serieCrit  = array_map(fn($g) => count(array_filter($g['items'], fn($i) => $i['nivel'] === 'Crítico')), $trimestres);
$serieRes   = array_map(fn($x) => (int) round($x['resolucion_media'] ?? 0), $riesgos);
$serieRiesg = array_map(fn($x) => $x['total'], $riesgos);

$ultimoAnio = (string) array_key_last($r['por_anio']);
$pctCrit    = $r['total'] ? round(100 * $r['criticas'] / $r['total']) : 0;

// Riesgo con mas incidencias
$top = null;
foreach ($riesgos as $x) {
    if (!$top || $x['total'] > $top['total']) { $top = $x; }
}
$maxRiesgo = max($serieRiesg ?: [1]) ?: 1;

$recientes = array_slice(array_reverse($inc), 0, 8);
$periodo   = $r['primera'] ? MESES_CORTOS[(int) substr($r['primera'], 5, 2) - 1] . ' ' . substr($r['primera'], 0, 4)
    . ' – ' . MESES_CORTOS[(int) substr($r['ultima'], 5, 2) - 1] . ' ' . substr($r['ultima'], 0, 4) : '';

layout_inicio('Tablero', 'tablero', ['Resumen']);
?>
<section class="page-head">
  <div>
    <h1>Bienvenido, <?= e($u['nombre']) ?></h1>
    <p>Gestión de incidencias de TI de Crehana según el instrumento de auditoría.</p>
  </div>
  <div class="actions">
    <span class="chip"><?= icono('calendario') ?><?= e(ucwords(mb_strtolower($periodo))) ?></span>
    <a class="btn btn-dark" href="<?= e(url('exportar.php')) ?>"><?= icono('descargar') ?>Exportar CSV</a>
  </div>
</section>

<section class="kpis">
  <article class="kpi">
    <div class="kpi-body">
      <div><div class="label">Total incidencias</div><div class="kpi-value"><?= $r['total'] ?> <small>registradas</small></div></div>
      <?= mini_barras($serieTotal) ?>
    </div>
    <div class="kpi-foot"><?= icono('info', 14) ?><span><b><?= (int) ($r['por_anio'][$ultimoAnio] ?? 0) ?></b> en <?= e($ultimoAnio) ?> · <?= count($r['por_anio']) ?> años</span></div>
  </article>
  <article class="kpi">
    <div class="kpi-body">
      <div><div class="label">Críticas</div><div class="kpi-value"><?= $r['criticas'] ?> <small><span class="dot" style="background:<?= e($niveles['Crítico']['color_fondo'] ?? '#E00') ?>"></span> nivel crítico</small></div></div>
      <?= mini_barras($serieCrit) ?>
    </div>
    <div class="kpi-foot"><?= icono('info', 14) ?><span><b><?= $pctCrit ?>%</b> del total · <?= $r['importantes'] ?> importantes</span></div>
  </article>
  <article class="kpi">
    <div class="kpi-body">
      <div><div class="label">Resolución media</div><div class="kpi-value"><?= e(formato_duracion($r['resolucion_media'])) ?></div></div>
      <?= mini_barras($serieRes) ?>
    </div>
    <div class="kpi-foot"><?= icono('reloj', 14) ?><span>Hasta el cierre: <b><?= e(formato_duracion($r['cierre_medio'])) ?></b></span></div>
  </article>
  <article class="kpi">
    <div class="kpi-body">
      <div><div class="label">Riesgos</div><div class="kpi-value"><?= count($riesgos) ?> <small>identificados</small></div></div>
      <?= mini_barras($serieRiesg) ?>
    </div>
    <div class="kpi-foot"><?= icono('gestion', 14) ?><span><b><?= $r['cerradas'] ?>/<?= $r['total'] ?></b> incidencias cerradas</span></div>
  </article>
</section>

<section class="grid-2">
  <article class="panel">
    <div class="panel-head">
      <span class="label">Tendencia de incidencias <?= icono('info', 14) ?></span>
    </div>
    <div class="panel-body">
      <div class="row between">
        <div class="row">
          <span class="sub">Total:</span><span class="big"><?= $r['total'] ?></span>
          <div class="legend">
            <?php foreach ($r['por_nivel'] as $nv => $n): if (!$n) { continue; } ?>
              <span><i class="dot" style="background:<?= e($niveles[$nv]['color_fondo']) ?>"></i><?= e($nv) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="seg" data-seg=".pix-wrap">
          <button type="button" class="on" data-show="g-mes" aria-pressed="true">Mensual</button>
          <button type="button" data-show="g-tri" aria-pressed="false">Trimestral</button>
        </div>
      </div>
      <?= grafico_cuadros(grupos_mensuales($r['por_mes']), 'g-mes') ?>
      <?= grafico_cuadros($trimestres, 'g-tri', true) ?>
    </div>
  </article>

  <article class="panel">
    <div class="panel-head">
      <span class="label">Incidencias por riesgo <?= icono('info', 14) ?></span>
      <a class="icon-btn" href="<?= e(url('riesgos.php')) ?>" aria-label="Ver riesgos"><?= icono('flecha', 14) ?></a>
    </div>
    <div class="panel-body">
      <div class="sub">Riesgo más recurrente</div>
      <div class="row" style="margin-top:6px"><span class="big"><?= e($top['codigo'] ?? '—') ?></span><span class="sub"><?= (int) ($top['total'] ?? 0) ?> incidencias</span></div>
      <div class="insight"><?= icono('chispa') ?><span><?= e($top['nombre'] ?? '') ?> concentra el <b><?= $r['total'] ? round(100 * ($top['total'] ?? 0) / $r['total']) : 0 ?>%</b> de los casos.</span></div>
      <div class="bars">
        <?php foreach ($riesgos as $x): ?>
          <a class="bar" href="<?= e(url('incidencias.php?riesgo=' . urlencode($x['codigo']))) ?>" title="<?= e($x['codigo'] . ' · ' . $x['nombre'] . ': ' . $x['total']) ?>">
            <span class="bar-num"><?= $x['total'] ?></span>
            <span class="bar-track"><span class="bar-fill" style="height:<?= round(100 * $x['total'] / $maxRiesgo) ?>%"></span></span>
          </a>
        <?php endforeach; ?>
      </div>
      <div class="bars-lbl"><?php foreach ($riesgos as $x): ?><span><?= e(substr($x['codigo'], 5)) ?></span><?php endforeach; ?></div>
    </div>
  </article>
</section>

<section class="panel">
  <div class="panel-head">
    <span class="label">Últimas incidencias <?= icono('info', 14) ?></span>
    <div class="table-tools">
      <label class="mini-search"><?= icono('buscar', 14) ?><input type="search" placeholder="Filtrar…" data-filter="#t-recientes" aria-label="Filtrar últimas incidencias"></label>
      <a class="btn" href="<?= e(url('incidencias.php')) ?>">Ver todas <?= icono('flecha', 14) ?></a>
    </div>
  </div>
  <div class="panel-body flush">
    <div class="table-wrap">
      <table id="t-recientes">
        <thead><tr><th>Código</th><th>Reportado por</th><th>Incidencia</th><th>Nivel</th><th>Responsable</th><th>Fecha</th><th>Duración</th></tr></thead>
        <tbody>
        <?php foreach ($recientes as $f): ?>
          <tr>
            <td class="code"><a href="<?= e(url('incidencia.php?codigo=' . urlencode($f['codigo']))) ?>"><?= e($f['codigo']) ?></a></td>
            <td class="nowrap"><?= e($f['usuario_reporta']) ?></td>
            <td><?= e($f['incidencia']) ?><span class="t2"><?= e($f['categoria']) ?></span></td>
            <td><?= pastilla_nivel($f['nivel'], $f['color_fondo']) ?></td>
            <td class="nowrap"><?= e($f['responsable']) ?></td>
            <td class="num"><?= e(formato_fecha($f['fecha_incidencia'])) ?></td>
            <td class="num"><?= e(formato_duracion($f['duracion'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php layout_fin();
