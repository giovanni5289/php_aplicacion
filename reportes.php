
<?php
/**
 * reportes.php
 * Consulta de préstamos por filtros.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_sesion();

$desde = trim($_GET['desde'] ?? '');
$hasta = trim($_GET['hasta'] ?? '');
$grupo = trim($_GET['grupo'] ?? '');
$material = trim($_GET['material'] ?? '');

$errores = [];

function fecha_reporte_valida($fecha)
{
    if ($fecha === '') {
        return true;
    }

    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

    return $d && $d->format('Y-m-d') === $fecha;
}

if (!fecha_reporte_valida($desde)) {
    $errores[] = 'La fecha inicial no es válida.';
}

if (!fecha_reporte_valida($hasta)) {
    $errores[] = 'La fecha final no es válida.';
}

if ($desde !== '' && $hasta !== '' && $desde > $hasta) {
    $errores[] = 'La fecha inicial no puede ser posterior a la fecha final.';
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

$prestamos = [];

if (!$errores) {
    $consulta = $conexion->prepare($sql);
    $consulta->execute($parametros);
    $prestamos = $consulta->fetchAll();
}

$totalResultados = count($prestamos);

$titulo = 'Reportes';
require 'encabezado.php';
?>

<h1>Reportes de préstamos</h1>

<p class="nota">
    Utiliza los filtros para consultar los movimientos del laboratorio.
</p>

<?php if ($errores) { ?>
    <div class="error">
        <?php foreach ($errores as $error) { ?>
            <p><?php echo e($error); ?></p>
        <?php } ?>
    </div>
<?php } ?>

<form method="get" action="reportes.php" class="formulario">

    <label>Fecha inicial
        <input
            type="date"
            name="desde"
            value="<?php echo e($desde); ?>"
        >
    </label>

    <label>Fecha final
        <input
            type="date"
            name="hasta"
            value="<?php echo e($hasta); ?>"
        >
    </label>

    <label>Grupo
        <input
            type="text"
            name="grupo"
            placeholder="Ejemplo: 5AM"
            value="<?php echo e($grupo); ?>"
        >
    </label>

    <label>Material
        <input
            type="search"
            name="material"
            placeholder="Nombre del material"
            value="<?php echo e($material); ?>"
        >
    </label>

    <button type="submit">Generar reporte</button>

    <a href="reportes.php">Limpiar filtros</a>

</form>

<h2>Resultados</h2>

<p>
    Se encontraron <strong><?php echo e($totalResultados); ?></strong>
    préstamo(s).
</p>

<?php if (!$errores) { ?>

    <?php
    $parametrosUrl = http_build_query([
        'desde' => $desde,
        'hasta' => $hasta,
        'grupo' => $grupo,
        'material' => $material
    ]);
    ?>

    <p>
        <a href="exportar_reporte.php?<?php echo e($parametrosUrl); ?>">
            Descargar reporte CSV
        </a>
    </p>

<?php } ?>

<?php if (!$prestamos) { ?>

    <p class="nota">No hay resultados para los filtros seleccionados.</p>

<?php } else { ?>

<div class="tabla">
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Material</th>
            <th>Matrícula</th>
            <th>Alumno</th>
            <th>Grupo</th>
            <th>Préstamo</th>
            <th>Fecha límite</th>
            <th>Devolución</th>
            <th>Estado</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($prestamos as $p) { ?>

            <?php
            $estado = $p['estado'];

            if (
                $estado === 'prestado' &&
                $p['fecha_limite'] !== null &&
                $p['fecha_limite'] < date('Y-m-d')
            ) {
                $estado = 'vencido';
            }
            ?>

            <tr>
                <td><?php echo e($p['id']); ?></td>
                <td><?php echo e($p['material']); ?></td>
                <td><?php echo e($p['matricula']); ?></td>
                <td><?php echo e($p['nombre']); ?></td>
                <td><?php echo e($p['grupo']); ?></td>
                <td><?php echo e($p['fecha']); ?></td>
                <td>
                    <?php echo $p['fecha_limite']
                        ? e($p['fecha_limite'])
                        : 'Sin fecha'; ?>
                </td>
                <td>
                    <?php echo $p['fecha_devolucion']
                        ? e($p['fecha_devolucion'])
                        : 'Pendiente'; ?>
                </td>
                <td><?php echo e($estado); ?></td>
            </tr>

        <?php } ?>
    </tbody>
</table>
</div>

<?php } ?>

<?php require 'pie.php'; ?>
