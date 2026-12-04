
<?php
/**
 * exportar_reporte.php
 * Exportación de préstamos a CSV.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_sesion();

$desde = trim($_GET['desde'] ?? '');
$hasta = trim($_GET['hasta'] ?? '');
$grupo = trim($_GET['grupo'] ?? '');
$material = trim($_GET['material'] ?? '');

function fecha_csv_valida($fecha)
{
    if ($fecha === '') {
        return true;
    }

    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

    return $d && $d->format('Y-m-d') === $fecha;
}

if (
    !fecha_csv_valida($desde) ||
    !fecha_csv_valida($hasta) ||
    ($desde !== '' && $hasta !== '' && $desde > $hasta)
) {
    http_response_code(400);
    exit('Los filtros de fecha no son válidos.');
}

$condiciones = [];
$parametros = [];

if ($desde !== '') {
    $condiciones[] = 'p.fecha >= ?';
    $parametros[] = $desde;
}

if ($hasta !== '') {
    $condiciones[] = 'p.fecha <= ?';
    $parametros[] = $hasta;
}

if ($grupo !== '') {
    $condiciones[] = 'a.grupo LIKE ?';
    $parametros[] = '%' . $grupo . '%';
}

if ($material !== '') {
    $condiciones[] = 'p.material LIKE ?';
    $parametros[] = '%' . $material . '%';
}

$sql = "SELECT p.id, p.material, p.matricula,
               a.nombre, a.grupo, p.fecha,
               p.fecha_limite, p.fecha_devolucion,
               p.estado
        FROM prestamos p
        JOIN alumnos a ON a.matricula = p.matricula";

if ($condiciones) {
    $sql .= ' WHERE ' . implode(' AND ', $condiciones);
}

$sql .= ' ORDER BY p.fecha DESC, p.id DESC';

$consulta = $conexion->prepare($sql);
$consulta->execute($parametros);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="reporte_prestamos.csv"');
header('Pragma: no-cache');
header('Expires: 0');

// BOM para que Excel reconozca correctamente los acentos.
echo "\xEF\xBB\xBF";

$salida = fopen('php://output', 'w');

fputcsv($salida, [
    'ID',
    'Material',
    'Matricula',
    'Alumno',
    'Grupo',
    'Fecha del prestamo',
    'Fecha limite',
    'Fecha de devolucion',
    'Estado'
]);

while ($p = $consulta->fetch(PDO::FETCH_ASSOC)) {

    $estado = $p['estado'];

    if (
        $estado === 'prestado' &&
        $p['fecha_limite'] !== null &&
        $p['fecha_limite'] < date('Y-m-d')
    ) {
        $estado = 'vencido';
    }

    $valores = [
        $p['id'],
        $p['material'],
        $p['matricula'],
        $p['nombre'],
        $p['grupo'],
        $p['fecha'],
        $p['fecha_limite'] ?? '',
        $p['fecha_devolucion'] ?? '',
        $estado
    ];

    // Evita que Excel interprete textos como fórmulas.
    foreach ($valores as &$valor) {
        $valor = (string) $valor;

        if (
            isset($valor[0]) &&
            in_array($valor[0], ['=', '+', '-', '@'], true)
        ) {
            $valor = "'" . $valor;
        }
    }
    unset($valor);

    fputcsv($salida, $valores);
}

fclose($salida);
exit;
