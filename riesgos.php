<?php
declare(strict_types=1);
require __DIR__ . '/includes/layout.php';
requiere_login();

$riesgos = datos_riesgos();

layout_inicio('Riesgos', 'riesgos', ['Riesgos']);
?>
<section class="page-head">
  <div>
    <h1>Riesgos identificados</h1>
    <p>Cada riesgo agrupa las incidencias de su historial (código RE00-<i>n</i>-<i>evento</i>).</p>
  </div>
  <div class="actions"><a class="btn" href="<?= e(url('matriz.php')) ?>"><?= icono('matriz') ?>Ver en la matriz</a></div>
</section>

<section class="cards">
  <?php foreach ($riesgos as $x): ?>
    <article class="rcard">
      <div class="rcard-top">
        <div class="folder" data-code="<?= e($x['codigo']) ?>"></div>
        <?= pastilla_nivel($x['nivel'], $x['color_fondo'], $x['puntaje']) ?>
      </div>
      <div>
        <h3><?= e($x['nombre']) ?></h3>
        <p><?= e($x['area']) ?></p>
        <p>Responsable: <strong style="color:var(--ink)"><?= e($x['responsable']) ?></strong></p>
      </div>
      <div class="stats">
        <div class="stat"><b><?= $x['total'] ?></b><span>incidencias</span></div>
        <div class="stat"><b><?= e(formato_duracion($x['resolucion_media'], true)) ?></b><span>resolución media</span></div>
        <div class="stat"><b><?= e(formato_fecha($x['ultima'], false)) ?></b><span>último evento</span></div>
      </div>
      <p class="sub" style="margin:0">Impacto <?= e(mb_strtolower($x['impacto_etiqueta'])) ?> (<?= $x['impacto'] ?>) · urgencia <?= e(mb_strtolower($x['urgencia_etiqueta'])) ?> (<?= $x['urgencia'] ?>)</p>
      <div class="actions">
        <a class="btn btn-dark" href="<?= e(url('incidencias.php?riesgo=' . urlencode($x['codigo']))) ?>"><?= icono('lista', 14) ?>Ver incidencias</a>
        <a class="btn" href="<?= e(url('gestion.php?riesgo=' . urlencode($x['codigo']))) ?>"><?= icono('gestion', 14) ?>Gestión</a>
      </div>
    </article>
  <?php endforeach; ?>
</section>
<?php layout_fin();
