
<?php
/**
 * alumnos.php · Gestión completa de alumnos.
 * CAMBIO 2 · Préstamo de material.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_sesion();

$matricula = '';
$nombre = '';
$grupo = '';
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // Registrar un alumno
    if ($accion === 'registrar') {
        $matricula = trim($_POST['matricula'] ?? '');
        $nombre = trim($_POST['nombre'] ?? '');
        $grupo = trim($_POST['grupo'] ?? '');

        if (!matricula_valida($matricula)) {
            $errores[] = 'La matrícula debe tener exactamente 14 dígitos.';
        }

        if ($nombre === '' || mb_strlen($nombre) > 80) {
            $errores[] = 'Escribe un nombre de máximo 80 caracteres.';
        }

        if ($grupo === '' || mb_strlen($grupo) > 10) {
            $errores[] = 'Escribe un grupo de máximo 10 caracteres.';
        }

        if (!$errores) {
            $sql = $conexion->prepare(
                'SELECT COUNT(*) FROM alumnos WHERE matricula = ?'
            );
            $sql->execute([$matricula]);

            if ($sql->fetchColumn() > 0) {
                $errores[] = 'Ya existe un alumno con esa matrícula.';
            } else {
                $sql = $conexion->prepare(
                    "INSERT INTO alumnos (matricula, nombre, grupo, estado)
                     VALUES (?, ?, ?, 'activo')"
                );
                $sql->execute([$matricula, $nombre, $grupo]);

                header('Location: alumnos.php?aviso=registrado');
                exit;
            }
        }
    }

    // Cambiar el grupo de varios alumnos
    if ($accion === 'grupo_masivo') {
        $nuevo_grupo = trim($_POST['nuevo_grupo'] ?? '');
        $seleccionados = $_POST['matriculas'] ?? [];

        if ($nuevo_grupo === '' || mb_strlen($nuevo_grupo) > 10) {
            $errores[] = 'Escribe un grupo válido de máximo 10 caracteres.';
        } elseif (!is_array($seleccionados) || count($seleccionados) === 0) {
            $errores[] = 'Selecciona al menos un alumno.';
        } else {
            $seleccionados = array_values(array_filter(
                $seleccionados,
                function ($m) {
                    return is_string($m) && matricula_valida($m);
                }
            ));

            if (!$seleccionados) {
                $errores[] = 'La selección de alumnos no es válida.';
            } else {
                $marcadores = implode(',', array_fill(0, count($seleccionados), '?'));

                $sql = $conexion->prepare(
                    "UPDATE alumnos
                     SET grupo = ?
                     WHERE estado = 'activo'
                     AND matricula IN ($marcadores)"
                );

                $sql->execute(array_merge([$nuevo_grupo], $seleccionados));

                header('Location: alumnos.php?aviso=grupocambiado');
                exit;
            }
        }
    }
}

// Consultar alumnos y cantidad de préstamos
$sql = $conexion->query(
    'SELECT a.matricula, a.nombre, a.grupo, a.estado,
            COUNT(p.id) AS total
     FROM alumnos a
     LEFT JOIN prestamos p ON p.matricula = a.matricula
     GROUP BY a.matricula, a.nombre, a.grupo, a.estado
     ORDER BY a.nombre'
);

$alumnos = $sql->fetchAll();

$avisos = [
    'registrado' => 'Alumno registrado correctamente.',
    'editado' => 'Datos del alumno actualizados.',
    'estado' => 'Estado del alumno actualizado.',
    'grupocambiado' => 'Grupo actualizado para los alumnos seleccionados.',
    'importados' => 'La importación de alumnos terminó.'
];

$aviso = $_GET['aviso'] ?? '';

$titulo = 'Alumnos';
require 'encabezado.php';
?>

<h1>Gestión de alumnos</h1>

<?php if (isset($avisos[$aviso])) { ?>
    <p class="ok"><?php echo e($avisos[$aviso]); ?></p>
<?php } ?>

<?php if ($errores) { ?>
    <div class="error">
        <p>No se pudo completar la operación:</p>
        <ul>
            <?php foreach ($errores as $error) { ?>
                <li><?php echo e($error); ?></li>
            <?php } ?>
        </ul>
    </div>
<?php } ?>

<h2>Registrar alumno</h2>

<form method="post" action="alumnos.php" class="formulario">
    <input type="hidden" name="accion" value="registrar">

    <label>Matrícula (14 dígitos)
        <input
            type="text"
            name="matricula"
            inputmode="numeric"
            maxlength="14"
            value="<?php echo e($matricula); ?>"
        >
    </label>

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
            placeholder="Ej. 5AM PRG"
            value="<?php echo e($grupo); ?>"
        >
    </label>

    <button type="submit">Registrar alumno</button>
</form>

<h2>Importar alumnos desde CSV</h2>

<p class="nota">
    El archivo debe contener tres columnas, en este orden:
    matrícula, nombre y grupo. Consulta el formato indicado en
    importar_alumnos.php.
</p>

<a href="importar_alumnos.php">Abrir importación CSV</a>

<h2>Cambiar grupo a varios alumnos</h2>

<form method="post" action="alumnos.php" class="formulario">
    <input type="hidden" name="accion" value="grupo_masivo">

    <label>Nuevo grupo
        <input
            type="text"
            name="nuevo_grupo"
            maxlength="10"
            placeholder="Ej. 6AM PRG"
        >
    </label>

    <p>Selecciona los alumnos que cambiarán de grupo:</p>

    <?php foreach ($alumnos as $alumno) {
        if ($alumno['estado'] === 'activo') { ?>
            <label class="seleccion-alumno">
                <input
                    type="checkbox"
                    name="matriculas[]"
                    value="<?php echo e($alumno['matricula']); ?>"
                >
                <?php echo e($alumno['nombre']); ?>
                — <?php echo e($alumno['matricula']); ?>
                (<?php echo e($alumno['grupo']); ?>)
            </label>
    <?php }
    } ?>

    <button type="submit">Cambiar grupo seleccionado</button>
</form>

<h2>Alumnos registrados</h2>

<p><?php echo count($alumnos); ?> alumno(s).</p>

<div class="tabla">
<table>
    <tr>
        <th>Matrícula</th>
        <th>Nombre</th>
        <th>Grupo</th>
        <th>Préstamos</th>
        <th>Estado</th>
        <th>Acciones</th>
    </tr>

    <?php foreach ($alumnos as $alumno) { ?>
        <tr>
            <td><?php echo e($alumno['matricula']); ?></td>
            <td><?php echo e($alumno['nombre']); ?></td>
            <td><?php echo e($alumno['grupo']); ?></td>
            <td>
                <a href="lista.php?busca=<?php echo e($alumno['matricula']); ?>">
                    <?php echo e($alumno['total']); ?> · Ver
                </a>
            </td>
            <td class="<?php echo e($alumno['estado']); ?>">
                <?php echo e($alumno['estado']); ?>
            </td>
            <td>
                <a href="editar_alumno.php?matricula=<?php echo e($alumno['matricula']); ?>">
                    Editar
                </a>

                <form method="post" action="baja_alumno.php">
                    <input
                        type="hidden"
                        name="matricula"
                        value="<?php echo e($alumno['matricula']); ?>"
                    >
                    <button type="submit">
                        <?php echo $alumno['estado'] === 'activo'
                            ? 'Dar de baja'
                            : 'Reactivar'; ?>
                    </button>
                </form>
            </td>
        </tr>
    <?php } ?>
</table>
</div>

<?php require 'pie.php'; ?>
