<?php
/**
 * Capa de datos. Todas las paginas obtienen la informacion por estas funciones:
 *
 *   datos_incidencias()                    las 37 incidencias con su nivel calculado
 *   datos_riesgos()                        los riesgos con sus indicadores
 *   datos_matriz()                         escalas, cruces y niveles de la matriz PMBOK
 *   nivel_prioridad($impacto, $urgencia)   nivel de un cruce (valor 1-5 o etiqueta)
 *   resumen()                              indicadores agregados para el tablero
 *
 * Todas las consultas son preparadas y cada funcion guarda su resultado en una
 * cache estatica para no repetir consultas en la misma peticion.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/** Matriz PMBOK: escalas, niveles (colores) y los 25 cruces urgencia x impacto. */
function datos_matriz(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $pdo = db();

    $escalas = ['impacto' => [], 'urgencia' => []];
    $st = $pdo->prepare('SELECT tipo, valor, etiqueta FROM escalas WHERE tipo IN (?, ?) ORDER BY tipo, valor');
    $st->execute(['impacto', 'urgencia']);
    foreach ($st as $f) {
        $escalas[$f['tipo']][(int) $f['valor']] = $f['etiqueta'];
    }

    $niveles = [];
    $st = $pdo->prepare('SELECT nivel, orden, color_fondo, color_texto, descripcion FROM niveles WHERE orden > ? ORDER BY orden');
    $st->execute([0]);
    foreach ($st as $f) {
        $f['orden'] = (int) $f['orden'];
        $niveles[$f['nivel']] = $f;
    }

    $celdas = [];
    $st = $pdo->prepare('SELECT urgencia_valor, impacto_valor, nivel FROM matriz_niveles WHERE urgencia_valor BETWEEN ? AND ?');
    $st->execute([1, 5]);
    foreach ($st as $f) {
        $celdas[(int) $f['urgencia_valor']][(int) $f['impacto_valor']] = $f['nivel'];
    }

    return $cache = [
        'impacto'  => $escalas['impacto'],
        'urgencia' => $escalas['urgencia'],
        'niveles'  => $niveles,
        'celdas'   => $celdas,
    ];
}

/**
 * Devuelve el nivel de prioridad del cruce impacto x urgencia, igual que la
 * formula del Excel (INDEX/MATCH sobre la tabla de consulta).
 * Acepta valores 1-5 o etiquetas ("Muy alto", "Media"...). Null si no existe.
 */
function nivel_prioridad($impacto, $urgencia): ?array
{
    $m = datos_matriz();
    $i = _valor_escala($m['impacto'], $impacto);
    $u = _valor_escala($m['urgencia'], $urgencia);
    if ($i === null || $u === null || !isset($m['celdas'][$u][$i])) {
        return null;
    }
    $nivel = $m['celdas'][$u][$i];
    $info  = $m['niveles'][$nivel] ?? ['color_fondo' => '#999999', 'color_texto' => '#FFFFFF', 'orden' => 9, 'descripcion' => ''];
    return [
        'nivel'       => $nivel,
        'puntaje'     => $i * $u,
        'orden'       => $info['orden'],
        'color_fondo' => $info['color_fondo'],
        'color_texto' => $info['color_texto'],
        'descripcion' => $info['descripcion'],
    ];
}

function _valor_escala(array $escala, $valor): ?int
{
    if (is_int($valor) || (is_string($valor) && ctype_digit($valor))) {
        $v = (int) $valor;
        return isset($escala[$v]) ? $v : null;
    }
    $buscado = mb_strtolower(trim((string) $valor));
    foreach ($escala as $v => $etiqueta) {
        if (mb_strtolower($etiqueta) === $buscado) {
            return $v;
        }
    }
    return null;
}

/** Las incidencias ordenadas por fecha, con etiquetas de escala y nivel calculado. */
function datos_incidencias(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $sql = 'SELECT i.id, i.codigo, i.riesgo_codigo, r.nombre AS riesgo_nombre, i.usuario_reporta, i.area,
                   i.fecha_incidencia, i.sintomas, i.incidencia, i.impacto, i.urgencia,
                   i.categoria, i.responsable, i.fecha_resolucion, i.actividad_resolucion,
                   i.fecha_cierre, i.duracion
              FROM incidencias i
              JOIN riesgos r ON r.codigo = i.riesgo_codigo
             WHERE i.id > ?
             ORDER BY i.fecha_incidencia, i.codigo';
    $st = db()->prepare($sql);
    $st->execute([0]);
    $m = datos_matriz();

    $cache = [];
    foreach ($st as $f) {
        $f['impacto']  = (int) $f['impacto'];
        $f['urgencia'] = (int) $f['urgencia'];
        $f['duracion'] = $f['duracion'] === null ? null : (int) $f['duracion'];
        $f['impacto_etiqueta']  = $m['impacto'][$f['impacto']] ?? '';
        $f['urgencia_etiqueta'] = $m['urgencia'][$f['urgencia']] ?? '';
        $np = nivel_prioridad($f['impacto'], $f['urgencia']);
        $f['nivel']       = $np['nivel'] ?? 'Sin nivel';
        $f['puntaje']     = $np['puntaje'] ?? 0;
        $f['nivel_orden'] = $np['orden'] ?? 9;
        $f['color_fondo'] = $np['color_fondo'] ?? '#999999';
        $f['color_texto'] = $np['color_texto'] ?? '#FFFFFF';
        $f['minutos_resolucion'] = $f['fecha_resolucion']
            ? (int) round((strtotime($f['fecha_resolucion']) - strtotime($f['fecha_incidencia'])) / 60)
            : null;
        $cache[] = $f;
    }
    return $cache;
}

/** Riesgos con su nivel y los indicadores de sus incidencias. */
function datos_riesgos(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $sql = 'SELECT r.codigo, r.nombre, r.area, r.responsable, r.impacto, r.urgencia,
                   r.perdida_bruta, r.perdida_neta, r.frecuencia, r.mitigacion, r.medida,
                   COUNT(i.id) AS total, MIN(i.fecha_incidencia) AS primera, MAX(i.fecha_incidencia) AS ultima,
                   AVG(i.duracion) AS duracion_media,
                   AVG(TIMESTAMPDIFF(MINUTE, i.fecha_incidencia, i.fecha_resolucion)) AS resolucion_media
              FROM riesgos r
              LEFT JOIN incidencias i ON i.riesgo_codigo = r.codigo
             WHERE r.codigo LIKE ?
             GROUP BY r.codigo, r.nombre, r.area, r.responsable, r.impacto, r.urgencia,
                      r.perdida_bruta, r.perdida_neta, r.frecuencia, r.mitigacion, r.medida
             ORDER BY CAST(SUBSTRING_INDEX(r.codigo, ?, -1) AS UNSIGNED)';
    $st = db()->prepare($sql);
    $st->execute(['%', '-']);
    $m = datos_matriz();

    $cache = [];
    foreach ($st as $f) {
        $f['impacto']  = (int) $f['impacto'];
        $f['urgencia'] = (int) $f['urgencia'];
        $f['total']    = (int) $f['total'];
        $f['duracion_media']   = $f['duracion_media'] === null ? null : (float) $f['duracion_media'];
        $f['resolucion_media'] = $f['resolucion_media'] === null ? null : (float) $f['resolucion_media'];
        $f['impacto_etiqueta']  = $m['impacto'][$f['impacto']] ?? '';
        $f['urgencia_etiqueta'] = $m['urgencia'][$f['urgencia']] ?? '';
        $np = nivel_prioridad($f['impacto'], $f['urgencia']);
        $f['nivel']       = $np['nivel'] ?? 'Sin nivel';
        $f['puntaje']     = $np['puntaje'] ?? 0;
        $f['color_fondo'] = $np['color_fondo'] ?? '#999999';
        $f['color_texto'] = $np['color_texto'] ?? '#FFFFFF';
        $cache[] = $f;
    }
    return $cache;
}

/** Indicadores agregados para el tablero (se calculan sobre datos_incidencias()). */
function resumen(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $inc = datos_incidencias();
    $m   = datos_matriz();

    $porNivel = array_fill_keys(array_keys($m['niveles']), 0);
    $porAnio = $porMes = $porRiesgo = $porCelda = [];
    $sumRes = $nRes = $sumDur = $nDur = $abiertas = 0;

    foreach ($inc as $f) {
        $porNivel[$f['nivel']] = ($porNivel[$f['nivel']] ?? 0) + 1;
        $anio = substr($f['fecha_incidencia'], 0, 4);
        $mes  = substr($f['fecha_incidencia'], 0, 7);
        $porAnio[$anio] = ($porAnio[$anio] ?? 0) + 1;
        $porMes[$mes][] = $f;
        $porRiesgo[$f['riesgo_codigo']] = ($porRiesgo[$f['riesgo_codigo']] ?? 0) + 1;
        $porCelda[$f['urgencia']][$f['impacto']] = ($porCelda[$f['urgencia']][$f['impacto']] ?? 0) + 1;
        if ($f['minutos_resolucion'] !== null) { $sumRes += $f['minutos_resolucion']; $nRes++; }
        if ($f['duracion'] !== null) { $sumDur += $f['duracion']; $nDur++; } else { $abiertas++; }
    }
    ksort($porAnio);
    ksort($porMes);

    // Serie mensual continua desde la primera hasta la ultima incidencia
    $meses = [];
    if ($inc) {
        $d   = new DateTime(substr($inc[0]['fecha_incidencia'], 0, 7) . '-01');
        $fin = new DateTime(substr($inc[count($inc) - 1]['fecha_incidencia'], 0, 7) . '-01');
        while ($d <= $fin) {
            $k = $d->format('Y-m');
            $meses[$k] = $porMes[$k] ?? [];
            $d->modify('+1 month');
        }
    }

    return $cache = [
        'total'             => count($inc),
        'por_nivel'         => $porNivel,
        'criticas'          => $porNivel['Crítico'] ?? 0,
        'importantes'       => $porNivel['Importante'] ?? 0,
        'abiertas'          => $abiertas,
        'cerradas'          => count($inc) - $abiertas,
        'riesgos'           => count($porRiesgo),
        'resolucion_media'  => $nRes ? $sumRes / $nRes : 0,   // minutos
        'cierre_medio'      => $nDur ? $sumDur / $nDur : 0,   // minutos
        'por_anio'          => $porAnio,
        'por_mes'           => $meses,
        'por_riesgo'        => $porRiesgo,
        'por_celda'         => $porCelda,
        'primera'           => $inc ? $inc[0]['fecha_incidencia'] : null,
        'ultima'            => $inc ? $inc[count($inc) - 1]['fecha_incidencia'] : null,
    ];
}

/** Formatea minutos como "1 d 4 h", "6 h" o "45 min". */
function formato_duracion(?float $minutos, bool $corto = false): string
{
    if ($minutos === null) {
        return '—';
    }
    $min = (int) round($minutos);
    if ($corto && $min >= 600 && $min < 1440) {
        return round($min / 60) . ' h';
    }
    if ($min < 60) {
        return $min . ' min';
    }
    $h = intdiv($min, 60);
    $d = intdiv($h, 24);
    $h %= 24;
    if ($d > 0) {
        return $d . ' d' . ($h ? ' ' . $h . ' h' : '');
    }
    $resto = $min % 60;
    return $h . ' h' . ($resto ? ' ' . $resto . ' min' : '');
}

/** Formatea una fecha DATETIME de MySQL como dd/mm/aaaa hh:mm. */
function formato_fecha(?string $fecha, bool $hora = true): string
{
    if (!$fecha) {
        return '—';
    }
    return date($hora ? 'd/m/Y H:i' : 'd/m/Y', strtotime($fecha));
}
