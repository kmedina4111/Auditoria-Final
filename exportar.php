<?php
declare(strict_types=1);
require __DIR__ . '/config/auth.php';
require __DIR__ . '/config/datos.php';
require __DIR__ . '/includes/filtros.php';
requiere_login();

$filas = filtros_aplicar(datos_incidencias(), filtros_leer());

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="incidencias_crehana_' . date('Ymd') . '.csv"');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel lea las tildes
$cols = [
    'Codigo' => 'codigo', 'Riesgo' => 'riesgo_codigo', 'Usuario' => 'usuario_reporta', 'Area' => 'area',
    'Fecha y hora de Incidencia' => 'fecha_incidencia', 'Sintomas' => 'sintomas', 'Incidencia' => 'incidencia',
    'Impacto' => 'impacto_etiqueta', 'Urgencia' => 'urgencia_etiqueta', 'Nivel prioridad' => 'nivel',
    'Puntaje' => 'puntaje', 'Categoria' => 'categoria', 'Responsable' => 'responsable',
    'Fecha y hora Resolucion' => 'fecha_resolucion', 'Actividad Resolucion' => 'actividad_resolucion',
    'Fecha y hora Cierre' => 'fecha_cierre', 'Duracion (min)' => 'duracion',
];
fputcsv($out, array_keys($cols), ';', '"', '\\');
foreach ($filas as $x) {
    $fila = [];
    foreach ($cols as $campo) {
        $v = (string) ($x[$campo] ?? '');
        // Evita inyeccion de formulas al abrir el CSV en Excel
        if ($v !== '' && strpbrk($v[0], '=+-@') !== false && !is_numeric($v)) {
            $v = "'" . $v;
        }
        $fila[] = $v;
    }
    fputcsv($out, $fila, ';', '"', '\\');
}
fclose($out);
