<?php
declare(strict_types=1);
require __DIR__ . '/includes/layout.php';
requiere_login();

$m       = datos_matriz();
$r       = resumen();
$riesgos = datos_riesgos();

// Riesgos ubicados en cada cruce
$enCelda = [];
foreach ($riesgos as $x) {
    $enCelda[$x['urgencia']][$x['impacto']][] = $x['codigo'];
}
$conteoNivel = $r['por_nivel'];
$riesgosNivel = [];
foreach ($riesgos as $x) {
    $riesgosNivel[$x['nivel']] = ($riesgosNivel[$x['nivel']] ?? 0) + 1;
}

layout_inicio('Matriz PMBOK', 'matriz', ['Matriz PMBOK']);
?>
<section class="page-head">
  <div>
    <h1>Matriz de riesgos PMBOK</h1>
    <p>Probabilidad / urgencia frente a impacto. Cada celda muestra el puntaje, su nivel y cuántas incidencias caen en ella.</p>
  </div>
</section>

<section class="grid-2">
  <article class="panel">
    <div class="panel-head"><span class="label">Matriz de evaluación <?= icono('info', 14) ?></span><span class="sub">Colores tomados del instrumento</span></div>
    <div class="panel-body">
      <div class="matrix">
        <div class="axis-y">Probabilidad / urgencia</div>
        <?php for ($u = 5; $u >= 1; $u--): ?>
          <div class="rlab"><?= e($m['urgencia'][$u] ?? '') ?><b><?= $u ?></b></div>
          <?php for ($i = 1; $i <= 5; $i++):
              $nv = $m['celdas'][$u][$i] ?? '';
              $info = $m['niveles'][$nv] ?? ['color_fondo' => '#EEE', 'color_texto' => '#111'];
              $n = $r['por_celda'][$u][$i] ?? 0; ?>
            <div class="mcell" style="background:<?= e($info['color_fondo']) ?>;color:<?= e($info['color_texto']) ?>" title="<?= e(($m['urgencia'][$u] ?? '') . ' × ' . ($m['impacto'][$i] ?? '') . ' = ' . $nv) ?>">
              <div><div class="score"><?= $u * $i ?></div><div class="lvl"><?= e($nv) ?></div></div>
              <?php if ($n): ?><span class="count" title="<?= $n ?> incidencias"><?= $n ?></span><?php endif; ?>
              <?php if (!empty($enCelda[$u][$i])): ?>
                <div class="chips"><?php foreach ($enCelda[$u][$i] as $c): ?><a href="<?= e(url('incidencias.php?riesgo=' . urlencode($c))) ?>"><?= e($c) ?></a><?php endforeach; ?></div>
              <?php endif; ?>
            </div>
          <?php endfor; ?>
        <?php endfor; ?>
        <span></span><span></span>
        <?php for ($i = 1; $i <= 5; $i++): ?><div class="clab"><b><?= $i ?></b><?= e($m['impacto'][$i] ?? '') ?></div><?php endfor; ?>
        <div class="axis-x">Impacto</div>
      </div>
    </div>
  </article>

  <article class="panel">
    <div class="panel-head"><span class="label">Leyenda <?= icono('info', 14) ?></span><span class="sub">incid. · riesgos</span></div>
    <div class="panel-body">
      <div class="legend-list">
        <?php foreach ($m['niveles'] as $nv => $info): ?>
          <div class="legend-item">
            <span class="dot" style="background:<?= e($info['color_fondo']) ?>"></span>
            <strong><?= e($nv) ?></strong>
            <span class="n"><?= (int) ($conteoNivel[$nv] ?? 0) ?> · <?= (int) ($riesgosNivel[$nv] ?? 0) ?></span>
            <p><?= e($info['descripcion']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="insight"><?= icono('chispa') ?><span>Los números blancos en la esquina de cada celda son las incidencias registradas en ese cruce; las etiquetas indican qué riesgo se ubica en ese cruce.</span></div>
    </div>
  </article>
</section>

<section class="panel">
  <div class="panel-head"><span class="label">Ubicación de los riesgos <?= icono('info', 14) ?></span></div>
  <div class="panel-body flush">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Riesgo</th><th>Nombre</th><th>Impacto</th><th>Urgencia</th><th>Nivel</th><th>Incidencias</th></tr></thead>
        <tbody>
        <?php foreach ($riesgos as $x): ?>
          <tr>
            <td class="code"><a href="<?= e(url('incidencias.php?riesgo=' . urlencode($x['codigo']))) ?>"><?= e($x['codigo']) ?></a></td>
            <td><?= e($x['nombre']) ?></td>
            <td class="nowrap"><?= e($x['impacto_etiqueta']) ?> <span class="tag"><?= $x['impacto'] ?></span></td>
            <td class="nowrap"><?= e($x['urgencia_etiqueta']) ?> <span class="tag"><?= $x['urgencia'] ?></span></td>
            <td><?= pastilla_nivel($x['nivel'], $x['color_fondo'], $x['puntaje']) ?></td>
            <td class="num"><?= $x['total'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php layout_fin();
