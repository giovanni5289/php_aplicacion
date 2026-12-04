
<?php
/**
 * editar_alumno.php · Modifica los datos de un alumno.
 * CAMBIO 2.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_sesion();

$matricula = trim($_GET['matricula'] ?? $_POST['matricula'] ?? '');

if (!matricula_valida($matricula)) {
    header('Location: alumnos.php');
    exit;
}

$sql = $conexion->prepare(
    'SELECT matricula, nombre, grupo, estado
     FROM alumnos WHERE matricula = ?'
);
$sql->execute([$matricula]);
$alumno = $sql->fetch();

if (!$alumno) {
    header('Location: alumnos.php');
    exit;
}

$nombre = $alumno['nombre'];
$grupo = $alumno['grupo'];
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $grupo = trim($_POST['grupo'] ?? '');

    if ($nombre === '' || mb_strlen($nombre) > 80) {
        $errores[] = 'El nombre es obligatorio y no debe superar 80 caracteres.';
    }

    if ($grupo === '' || mb_strlen($grupo) > 10) {
        $errores[] = 'El grupo es obligatorio y no debe superar 10 caracteres.';
    }

    if (!$errores) {
        $sql = $conexion->prepare(
            'UPDATE alumnos SET nombre = ?, grupo = ?
             WHERE matricula = ?'
        );
        $sql->execute([$nombre, $grupo, $matricula]);

        header('Location: alumnos.php?aviso=editado');
        exit;
    }
}

$titulo = 'Editar alumno';
require 'encabezado.php';
?>

<h1>Editar alumno</h1>

<p><strong>Matrícula:</strong> <?php echo e($matricula); ?></p>

<?php if ($errores) { ?>
    <div class="error">
        <ul>
            <?php foreach ($errores as $error) { ?>
                <li><?php echo e($error); ?></li>
            <?php } ?>
        </ul>
    </div>
<?php } ?>

<form method="post" action="editar_alumno.php" class="formulario">
    <input type="hidden" name="matricula" value="<?php echo e($matricula); ?>">

    <label>Nombre completo
        <input
            type="text"
            name="nombre"
            maxlength="80"
            value="<?php echo e($nombre); ?>"
        >
    </label>

    <label>Grupo
        <input
            type="text"
            name="grupo"
            maxlength="10"
            value="<?php echo e($grupo); ?>"
        >
    </label>

    <button type="submit">Guardar cambios</button>
    <a href="alumnos.php">Cancelar</a>
</form>

<?php require 'pie.php'; ?>
