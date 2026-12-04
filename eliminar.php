
<?php
/**
 * eliminar.php
 * Eliminación de préstamos exclusiva del administrador.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_permiso('admin');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    header('Location: lista.php?aviso=noexiste');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Obtener los datos antes de eliminar.
    $sql = $conexion->prepare(
        'SELECT material, matricula
         FROM prestamos
         WHERE id = ?'
    );

    $sql->execute([$id]);
    $prestamo = $sql->fetch();

    if (!$prestamo) {
        header('Location: lista.php?aviso=noexiste');
        exit;
    }

    $sql = $conexion->prepare(
        'DELETE FROM prestamos WHERE id = ?'
    );

    $sql->execute([$id]);

    if ($sql->rowCount() > 0) {

        registrar_bitacora(
            $conexion,
            'Eliminación de préstamo',
            'Préstamo #' . $id .
            ', material: ' . $prestamo['material'] .
            ', matrícula: ' . $prestamo['matricula']
        );

        header('Location: lista.php?aviso=eliminado');

    } else {
        header('Location: lista.php?aviso=noexiste');
    }

    exit;
}

$sql = $conexion->prepare(
    'SELECT p.*, a.nombre
     FROM prestamos p
     JOIN alumnos a ON a.matricula = p.matricula
     WHERE p.id = ?'
);

$sql->execute([$id]);
$prestamo = $sql->fetch();

if (!$prestamo) {
    header('Location: lista.php?aviso=noexiste');
    exit;
}

$titulo = 'Eliminar préstamo';
require 'encabezado.php';
?>

<h1>¿Eliminar este préstamo?</h1>

<p class="error">Esta acción no se puede deshacer.</p>

<ul>
    <li><strong>#:</strong> <?php echo e($prestamo['id']); ?></li>
    <li><strong>Material:</strong> <?php echo e($prestamo['material']); ?></li>
    <li><strong>Matrícula:</strong> <?php echo e($prestamo['matricula']); ?></li>
    <li><strong>Alumno:</strong> <?php echo e($prestamo['nombre']); ?></li>
    <li><strong>Fecha:</strong> <?php echo e($prestamo['fecha']); ?></li>
</ul>

<form method="post" action="eliminar.php">
    <input
        type="hidden"
        name="id"
        value="<?php echo e($prestamo['id']); ?>"
    >

    <button type="submit" class="peligro">
        Sí, eliminar
    </button>

    <a href="lista.php">Cancelar</a>
</form>

<?php require 'pie.php'; ?>
