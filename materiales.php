<?php
/**
 * materiales.php · Catálogo de materiales.
 * CAMBIO 1 · Préstamo de material.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_sesion();

$nombre = '';
$categoria = '';
$errores = [];

// Registrar un material
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'registrar') {
        $nombre = trim($_POST['nombre'] ?? '');
        $categoria = trim($_POST['categoria'] ?? '');

        if ($nombre === '') {
            $errores[] = 'El nombre del material es obligatorio.';
        } elseif (mb_strlen($nombre) > 80) {
            $errores[] = 'El nombre no debe superar 80 caracteres.';
        }

        if ($categoria === '') {
            $errores[] = 'La categoría es obligatoria.';
        } elseif (mb_strlen($categoria) > 50) {
            $errores[] = 'La categoría no debe superar 50 caracteres.';
        }

        if (count($errores) === 0) {
            try {
                $sql = $conexion->prepare(
                    'INSERT INTO materiales (nombre, categoria)
                     VALUES (?, ?)'
                );
                $sql->execute([$nombre, $categoria]);

                header('Location: materiales.php?aviso=registrado');
                exit;
            } catch (PDOException $e) {
                $errores[] = 'Ese material ya existe o no pudo registrarse.';
            }
        }
    }

    // Cambiar el estado de un material
    if ($accion === 'estado') {
        $id = (int) ($_POST['id'] ?? 0);

        $sql = $conexion->prepare(
            "UPDATE materiales
             SET estado = CASE
                 WHEN estado = 'activo' THEN 'inactivo'
                 ELSE 'activo'
             END
             WHERE id = ?"
        );

        $sql->execute([$id]);

        header('Location: materiales.php?aviso=actualizado');
        exit;
    }
}

// Consultar materiales
$materiales = $conexion->query(
    'SELECT m.*,
            COUNT(p.id) AS total_prestamos
     FROM materiales m
     LEFT JOIN prestamos p ON p.material_id = m.id
     GROUP BY m.id, m.nombre, m.categoria, m.estado
     ORDER BY m.nombre'
)->fetchAll();

$aviso = $_GET['aviso'] ?? '';

$titulo = 'Catálogo de materiales';
require 'encabezado.php';
?>

<h1>Catálogo de materiales</h1>

<?php if ($aviso === 'registrado') { ?>
    <p class="ok">Material registrado correctamente.</p>
<?php } ?>

<?php if ($aviso === 'actualizado') { ?>
    <p class="ok">Estado del material actualizado.</p>
<?php } ?>

<?php if (count($errores) > 0) { ?>
    <div class="error">
        <p>No se pudo completar la operación:</p>
        <ul>
            <?php foreach ($errores as $error) { ?>
                <li><?php echo e($error); ?></li>
            <?php } ?>
        </ul>
    </div>
<?php } ?>

<h2>Registrar material</h2>

<form method="post" action="materiales.php" class="formulario">

    <input type="hidden" name="accion" value="registrar">

    <label>Nombre del material
        <input
            type="text"
            name="nombre"
            maxlength="80"
            value="<?php echo e($nombre); ?>"
        >
    </label>

    <label>Categoría
        <select name="categoria">
            <option value="">Selecciona una categoría</option>
            <option value="Cómputo">Cómputo</option>
            <option value="Accesorios">Accesorios</option>
            <option value="Audio y video">Audio y video</option>
            <option value="Cables">Cables</option>
            <option value="Otros">Otros</option>
        </select>
    </label>

    <button type="submit">Registrar material</button>
</form>

<h2>Materiales registrados</h2>

<p><?php echo count($materiales); ?> material(es) en el catálogo.</p>

<div class="tabla">
<table>
    <tr>
        <th>Nombre</th>
        <th>Categoría</th>
        <th>Préstamos</th>
        <th>Estado</th>
        <th>Acción</th>
    </tr>

    <?php foreach ($materiales as $material) { ?>
        <tr>
            <td><?php echo e($material['nombre']); ?></td>
            <td><?php echo e($material['categoria']); ?></td>
            <td><?php echo e($material['total_prestamos']); ?></td>
            <td class="<?php echo e($material['estado']); ?>">
                <?php echo e($material['estado']); ?>
            </td>
            <td>
                <form method="post" action="materiales.php">
                    <input type="hidden" name="accion" value="estado">
                    <input
                        type="hidden"
                        name="id"
                        value="<?php echo e($material['id']); ?>"
                    >
                    <button type="submit">
                        <?php echo $material['estado'] === 'activo'
                            ? 'Desactivar'
                            : 'Activar'; ?>
                    </button>
                </form>
            </td>
        </tr>
    <?php } ?>
</table>
</div>

<p class="nota">
    Los materiales inactivos ya no estarán disponibles para nuevos préstamos.
</p>

<?php require 'pie.php'; ?>