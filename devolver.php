
<?php
/**
 * devolver.php
 * Registro de devolución con bitácora.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_permiso('admin', 'encargado');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: lista.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    header('Location: lista.php?aviso=noexiste');
    exit;
}

$sql = $conexion->prepare(
    "UPDATE prestamos
     SET estado = 'devuelto',
         fecha_devolucion = CURDATE()
     WHERE id = ?
       AND estado = 'prestado'"
);

$sql->execute([$id]);

if ($sql->rowCount() === 0) {
    header('Location: lista.php?aviso=noexiste');
    exit;
}

registrar_bitacora(
    $conexion,
    'Devolución de préstamo',
    'Se registró la devolución del préstamo #' . $id
);

header('Location: lista.php?aviso=devuelto');
exit;
