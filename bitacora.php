
<?php
/**
 * bitacora.php
 * Consulta de actividades del sistema.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_permiso('admin');

$sql = $conexion->query(
    'SELECT id, usuario, accion, detalle, fecha
     FROM bitacora
     ORDER BY fecha DESC
     LIMIT 300'
);

$registros = $sql->fetchAll();

$titulo = 'Bitácora';
require 'encabezado.php';
?>

<h1>Bitácora de actividades</h1>

<p class="nota">
    Se muestran los últimos 300 movimientos registrados.
</p>

<div class="tabla-contenedor">
<table>
    <thead>
        <tr>
            <th>Fecha</th>
            <th>Usuario</th>
            <th>Acción</th>
            <th>Detalle</th>
        </tr>
    </thead>

    <tbody>
        <?php if (!$registros) { ?>
            <tr>
                <td colspan="4">Todavía no hay movimientos registrados.</td>
            </tr>
        <?php } ?>

        <?php foreach ($registros as $r) { ?>
            <tr>
                <td><?php echo e($r['fecha']); ?></td>
                <td><?php echo e($r['usuario']); ?></td>
                <td><?php echo e($r['accion']); ?></td>
                <td><?php echo e($r['detalle']); ?></td>
            </tr>
        <?php } ?>
    </tbody>
</table>
</div>

<?php require 'pie.php'; ?>
