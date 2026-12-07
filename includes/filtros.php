<?php
/**
 * Filtros comunes (busqueda, riesgo, nivel y año) para las tablas de incidencias.
 */
declare(strict_types=1);

function filtros_leer(): array
{
    return [
        'q'      => trim(param_texto($_GET, 'q')),
        'riesgo' => param_texto($_GET, 'riesgo'),
        'nivel'  => param_texto($_GET, 'nivel'),
        'anio'   => param_texto($_GET, 'anio'),
    ];
}

function filtros_aplicar(array $filas, array $f): array
{
    $q = mb_strtolower($f['q']);
    return array_values(array_filter($filas, function ($x) use ($f, $q) {
        if ($f['riesgo'] !== '' && $x['riesgo_codigo'] !== $f['riesgo']) { return false; }
        if ($f['nivel'] !== '' && $x['nivel'] !== $f['nivel']) { return false; }
        if ($f['anio'] !== '' && substr($x['fecha_incidencia'], 0, 4) !== $f['anio']) { return false; }
        if ($q !== '') {
            $texto = mb_strtolower(implode(' ', [
                $x['codigo'], $x['usuario_reporta'], $x['area'], $x['sintomas'], $x['incidencia'],
                $x['categoria'], $x['responsable'], $x['actividad_resolucion'] ?? '',
            ]));
            if (mb_strpos($texto, $q) === false) { return false; }
        }
        return true;
    }));
}

function filtros_form(array $f, int $mostrados, int $total, string $accion): string
{
    $riesgos = datos_riesgos();
    $niveles = datos_matriz()['niveles'];
    $anios = array_keys(resumen()['por_anio']);

    $sel = function (string $nombre, string $vacio, array $opciones, string $actual): string {
        $h = '<select name="' . $nombre . '" aria-label="' . e($vacio) . '"><option value="">' . e($vacio) . '</option>';
        foreach ($opciones as $valor => $texto) {
            $h .= '<option value="' . e($valor) . '"' . ((string) $valor === $actual ? ' selected' : '') . '>' . e($texto) . '</option>';
        }
        return $h . '</select>';
    };

    $h = '<form class="filters" method="get" action="' . e(url($accion)) . '" data-auto>';
    $h .= '<input type="search" name="q" value="' . e($f['q']) . '" placeholder="Buscar por código, usuario, síntoma…" aria-label="Buscar">';
    $h .= $sel('riesgo', 'Todos los riesgos', array_combine(array_column($riesgos, 'codigo'), array_map(fn($x) => $x['codigo'] . ' · ' . $x['nombre'], $riesgos)), $f['riesgo']);
    $h .= $sel('nivel', 'Todos los niveles', array_combine(array_keys($niveles), array_keys($niveles)), $f['nivel']);
    $h .= $sel('anio', 'Todos los años', array_combine($anios, $anios), $f['anio']);
    $h .= '<button class="btn btn-dark" type="submit">' . icono('filtro', 14) . 'Filtrar</button>';
    if (array_filter($f, fn($v) => $v !== '')) {
        $h .= '<a class="btn" href="' . e(url($accion)) . '">Limpiar</a>';
    }
    $h .= '<span class="count">' . $mostrados . ' de ' . $total . '</span></form>';
    return $h;
}
