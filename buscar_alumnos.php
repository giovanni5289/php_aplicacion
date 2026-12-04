
<?php
/**
 * buscar_alumnos.php · Búsqueda para autocompletado.
 * CAMBIO 2.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_sesion();

header('Content-Type: application/json; charset=utf-8');

$busqueda = trim($_GET['q'] ?? '');

if (mb_strlen($busqueda) < 2) {
    echo json_encode([]);
    exit;
}

$sql = $conexion->prepare(
    "SELECT matricula, nombre, grupo
     FROM alumnos
     WHERE estado = 'activo'
       AND (nombre LIKE ? OR matricula LIKE ?)
     ORDER BY nombre
     LIMIT 10"
);

$termino = '%' . $busqueda . '%';
$sql->execute([$termino, $termino]);

echo json_encode(
    $sql->fetchAll(),
    JSON_UNESCAPED_UNICODE
);
exit;
