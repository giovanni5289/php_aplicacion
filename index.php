
<?php
/**
 * index.php
 * Panel principal y resumen del sistema.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_sesion();

$total = $conexion->query(
    'SELECT COUNT(*) FROM prestamos'
)->fetchColumn();

$total_prestados = $conexion->query(
    "SELECT COUNT(*) FROM prestamos WHERE estado = 'prestado'"
)->fetchColumn();

$total_devueltos = $conexion->query(
    "SELECT COUNT(*) FROM prestamos WHERE estado = 'devuelto'"
)->fetchColumn();

$total_materiales = $conexion->query(
    "SELECT COUNT(*) FROM materiales WHERE estado = 'activo'"
)->fetchColumn();

$total_alumnos = $conexion->query(
    "SELECT COUNT(*) FROM alumnos WHERE estado = 'activo'"
)->fetchColumn();

$total_vencidos = $conexion->query(
    "SELECT COUNT(*) FROM prestamos
     WHERE estado = 'prestado'
       AND fecha_limite IS NOT NULL
       AND fecha_limite < CURDATE()"
)->fetchColumn();

$ultimos = $conexion->query(
    "SELECT p.id, p.material, p.fecha, p.fecha_limite,
            p.estado, a.nombre, a.grupo
     FROM prestamos p
     JOIN alumnos a ON a.matricula = p.matricula
     ORDER BY p.id DESC
     LIMIT 8"
)->fetchAll();

$titulo = 'Panel de control';
require 'encabezado.php';
?>

<h1><?php echo e(APP_NOMBRE); ?></h1>

<p>
    Panel de control del sistema de préstamos del laboratorio.
</p>

<h2>Resumen general</h2>

<div class="resumen">

    <div class="tarjeta">
        <h3>Total de préstamos</h3>
        <p class="numero"><?php echo e($total); ?></p>
    </div>

    <div class="tarjeta">
        <h3>Préstamos activos</h3>
        <p class="numero"><?php echo e($total_prestados); ?></p>
    </div>

    <div class="tarjeta">
        <h3>Préstamos devueltos</h3>
        <p class="numero"><?php echo e($total_devueltos); ?></p>
    </div>

    <div class="tarjeta tarjeta-vencidos">
        <h3>Préstamos vencidos</h3>
        <p class="numero"><?php echo e($total_vencidos); ?></p>
        <a href="lista.php?filtro=vencidos">Consultar vencidos</a>
    </div>

    <div class="tarjeta">
        <h3>Materiales activos</h3>
        <p class="numero"><?php echo e($total_materiales); ?></p>
    </div>

    <div class="tarjeta">
        <h3>Alumnos activos</h3>
        <p class="numero"><?php echo e($total_alumnos); ?></p>
    </div>

</div>

<h2>Accesos rápidos</h2>

<div class="accesos">
    <a href="lista.php">Consultar préstamos</a>

    <?php if (in_array($_SESSION['rol'] ?? '', ['admin', 'encargado'], true)) { ?>
        <a href="nuevo.php">Registrar préstamo</a>
    <?php } ?>

    <a href="estadisticas.php">Ver estadísticas</a>
    <a href="reportes.php">Consultar reportes</a>

    <?php if (($_SESSION['rol'] ?? '') === 'admin') { ?>
        <a href="materiales.php">Administrar materiales</a>
        <a href="alumnos.php">Administrar alumnos</a>
    <?php } ?>
</div>

<h2>Últimos préstamos registrados</h2>

<?php if (!$ultimos) { ?>

    <p class="nota">Todavía no hay préstamos registrados.</p>

<?php } else { ?>

<div class="tabla">
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Material</th>
            <th>Alumno</th>
            <th>Grupo</th>
            <th>Fecha</th>
            <th>Fecha límite</th>
            <th>Estado</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($ultimos as $p) { ?>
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
                <td><?php echo e($p['nombre']); ?></td>
                <td><?php echo e($p['grupo']); ?></td>
                <td><?php echo e($p['fecha']); ?></td>
                <td>
                    <?php echo $p['fecha_limite']
                        ? e($p['fecha_limite'])
                        : 'Sin fecha'; ?>
                </td>
                <td><?php echo e($estado); ?></td>
            </tr>
        <?php } ?>
    </tbody>
</table>
</div>

<?php } ?>

<?php require 'pie.php'; ?>
