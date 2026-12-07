<?php
/**
 * Graficos en HTML/CSS puro (sin librerias): cuadros por incidencia y mini barras.
 */
declare(strict_types=1);

const MESES_CORTOS = ['ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SET', 'OCT', 'NOV', 'DIC'];
const MESES_LARGOS = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Setiembre', 'Octubre', 'Noviembre', 'Diciembre'];

/**
 * Grafico de cuadros: cada columna es un periodo y cada cuadro una incidencia,
 * coloreado segun su nivel. $grupos = [['corta'=>..., 'larga'=>..., 'inicio'=>bool, 'items'=>[...]]]
 */
function grafico_cuadros(array $grupos, string $id, bool $oculto = false): string
{
    $max = 0;
    foreach ($grupos as $g) {
        $max = max($max, count($g['items']));
    }
    $filas = max(6, $max + 2);
    $niveles = datos_matriz()['niveles'];

    $h = '<div class="pix-wrap" id="' . e($id) . '"' . ($oculto ? ' hidden' : '') . '>';
    $h .= '<div class="pix-axis"><span>0</span><span>' . $filas . '</span></div>';
    $h .= '<div class="pix-scroll"><div class="pix" style="--cols:' . count($grupos) . '">';
    foreach ($grupos as $g) {
        $items = $g['items'];
        usort($items, fn($a, $b) => $a['nivel_orden'] <=> $b['nivel_orden']);
        $porNivel = [];
        foreach ($items as $it) {
            $porNivel[$it['nivel']] = ($porNivel[$it['nivel']] ?? 0) + 1;
        }
        $h .= '<div class="pix-col' . ($g['inicio'] ? ' year-start' : '') . '" tabindex="0">';
        $h .= '<div class="tip"><strong>' . e($g['larga']) . '</strong>';
        if (!$items) {
            $h .= '<span>Sin incidencias</span>';
        }
        foreach ($porNivel as $nv => $n) {
            $h .= '<span><i class="dot" style="background:' . e($niveles[$nv]['color_fondo'] ?? '#999') . '"></i>' . e($nv) . ' <b>' . $n . '</b></span>';
        }
        $h .= '</div><div class="pix-cells">';
        for ($i = 0; $i < $filas; $i++) {
            if (isset($items[$i])) {
                $h .= '<i class="lv" style="background:' . e($items[$i]['color_fondo']) . '"></i>';
            } else {
                $h .= '<i></i>';
            }
        }
        $h .= '</div><span class="pix-lbl"><em>' . e($g['corta']) . '</em></span></div>';
    }
    return $h . '</div></div></div>';
}

/** Agrupa la serie mensual de resumen() para grafico_cuadros(). */
function grupos_mensuales(array $porMes): array
{
    $g = [];
    foreach ($porMes as $ym => $items) {
        [$a, $m] = array_map('intval', explode('-', $ym));
        $g[] = [
            'corta'  => $m === 1 || !$g ? (string) $a : ($m % 3 === 1 ? MESES_CORTOS[$m - 1] : ''),
            'larga'  => MESES_LARGOS[$m - 1] . ' ' . $a,
            'inicio' => $m === 1 || !$g,
            'items'  => $items,
        ];
    }
    return $g;
}

/** Agrupa la serie mensual por trimestres. */
function grupos_trimestrales(array $porMes): array
{
    $t = [];
    foreach ($porMes as $ym => $items) {
        [$a, $m] = array_map('intval', explode('-', $ym));
        $k = $a . '-' . intdiv($m - 1, 3);
        $t[$k]['a'] = $a;
        $t[$k]['q'] = intdiv($m - 1, 3) + 1;
        $t[$k]['items'] = array_merge($t[$k]['items'] ?? [], $items);
    }
    $g = [];
    foreach ($t as $x) {
        $g[] = [
            'corta'  => $x['q'] === 1 || !$g ? (string) $x['a'] : 'T' . $x['q'],
            'larga'  => 'Trimestre ' . $x['q'] . ' · ' . $x['a'],
            'inicio' => $x['q'] === 1 || !$g,
            'items'  => $x['items'],
        ];
    }
    return $g;
}

/** Mini barras verticales para las tarjetas KPI. */
function mini_barras(array $valores): string
{
    $max = max($valores ?: [1]) ?: 1;
    $ultimo = array_key_last($valores);
    $h = '<div class="spark" aria-hidden="true">';
    foreach ($valores as $k => $v) {
        $alto = max(3, (int) round(34 * $v / $max));
        $h .= '<i' . ($k === $ultimo ? ' class="on"' : '') . ' style="height:' . $alto . 'px"></i>';
    }
    return $h . '</div>';
}
