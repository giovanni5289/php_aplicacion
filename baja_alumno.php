
<?php
/**
 * baja_alumno.php · Dar de baja o reactivar alumnos.
 * CAMBIO 2.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_sesion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: alumnos.php');
    exit;
}

$matricula = trim($_POST['matricula'] ?? '');

if (!matricula_valida($matricula)) {
    header('Location: alumnos.php');
    exit;
}

$sql = $conexion->prepare(
    "UPDATE alumnos
     SET estado = CASE
         WHEN estado = 'activo' THEN 'inactivo'
         ELSE 'activo'
     END
     WHERE matricula = ?"
);

$sql->execute([$matricula]);

header('Location: alumnos.php?aviso=estado');
exit;
