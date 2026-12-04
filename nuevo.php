
<?php
/**
 * nuevo.php
 * Registro de préstamos con roles, catálogo y fechas.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_permiso('admin', 'encargado');

$material_id = '';
$matricula = '';
$alumno_busqueda = '';
$fecha = date('Y-m-d');
$fecha_limite = '';
$errores = [];

$materiales = $conexion->query(
    "SELECT id, nombre
     FROM materiales
     WHERE estado = 'activo'
     ORDER BY nombre"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $material_id = (int) ($_POST['material_id'] ?? 0);
    $matricula = trim($_POST['matricula'] ?? '');
    $alumno_busqueda = trim($_POST['alumno_busqueda'] ?? '');
    $fecha = trim($_POST['fecha'] ?? '');
    $fecha_limite = trim($_POST['fecha_limite'] ?? '');

    $sql = $conexion->prepare(
        "SELECT nombre
         FROM materiales
         WHERE id = ? AND estado = 'activo'"
    );

    $sql->execute([$material_id]);
    $material = $sql->fetch();

    if (!$material) {
        $errores[] = 'Selecciona un material válido y activo.';
    }

    if (!matricula_valida($matricula)) {
        $errores[] = 'Busca y selecciona un alumno válido.';
    } else {

        $sql = $conexion->prepare(
            "SELECT COUNT(*)
             FROM alumnos
             WHERE matricula = ? AND estado = 'activo'"
        );

        $sql->execute([$matricula]);

        if ($sql->fetchColumn() == 0) {
            $errores[] = 'El alumno no existe o está dado de baja.';
        }
    }

    $fechaValida = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
    $fechaLimiteValida = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha_limite);

    if (!$fechaValida || $fechaValida->format('Y-m-d') !== $fecha) {
        $errores[] = 'La fecha del préstamo no es válida.';
    }

    if (
        !$fechaLimiteValida ||
        $fechaLimiteValida->format('Y-m-d') !== $fecha_limite
    ) {
        $errores[] = 'La fecha límite no es válida.';
    }

    if (
        $fechaValida &&
        $fechaLimiteValida &&
        $fechaLimiteValida < $fechaValida
    ) {
        $errores[] = 'La fecha límite debe ser igual o posterior a la fecha del préstamo.';
    }

    if (!$errores) {

        $sql = $conexion->prepare(
            'INSERT INTO prestamos
             (material, material_id, matricula, fecha, fecha_limite)
             VALUES (?, ?, ?, ?, ?)'
        );

        $sql->execute([
            $material['nombre'],
            $material_id,
            $matricula,
            $fecha,
            $fecha_limite
        ]);

        $idNuevo = $conexion->lastInsertId();

        registrar_bitacora(
            $conexion,
            'Registro de préstamo',
            'Préstamo #' . $idNuevo .
            ', material: ' . $material['nombre'] .
            ', matrícula: ' . $matricula
        );

        header('Location: lista.php?aviso=registrado');
        exit;
    }
}

$titulo = 'Nuevo préstamo';
require 'encabezado.php';
?>

<h1>Nuevo préstamo</h1>

<?php if ($errores) { ?>
    <div class="error">
        <p>No se guardó. Revisa lo siguiente:</p>
        <ul>
            <?php foreach ($errores as $error) { ?>
                <li><?php echo e($error); ?></li>
            <?php } ?>
        </ul>
    </div>
<?php } ?>

<form method="post" action="nuevo.php" class="formulario" id="formPrestamo">

    <label>Material
        <select name="material_id" required>
            <option value="">Selecciona un material</option>

            <?php foreach ($materiales as $material) { ?>
                <option
                    value="<?php echo e($material['id']); ?>"
                    <?php echo (string) $material_id === (string) $material['id']
                        ? 'selected'
                        : ''; ?>
                >
                    <?php echo e($material['nombre']); ?>
                </option>
            <?php } ?>
        </select>
    </label>

    <label>Buscar alumno por nombre o matrícula
        <input
            type="text"
            id="alumnoBusqueda"
            name="alumno_busqueda"
            autocomplete="off"
            placeholder="Escribe al menos 2 caracteres"
            value="<?php echo e($alumno_busqueda); ?>"
        >
    </label>

    <div id="sugerenciasAlumnos" class="sugerencias"></div>

    <input
        type="hidden"
        name="matricula"
        id="matriculaAlumno"
        value="<?php echo e($matricula); ?>"
    >

    <p id="alumnoSeleccionado" class="nota">
        <?php
        echo $matricula !== ''
            ? 'Matrícula seleccionada: ' . e($matricula)
            : 'Selecciona un alumno de los resultados.';
        ?>
    </p>

    <label>Fecha del préstamo
        <input
            type="date"
            name="fecha"
            id="fechaPrestamo"
            value="<?php echo e($fecha); ?>"
            required
        >
    </label>

    <label>Fecha límite de devolución
        <input
            type="date"
            name="fecha_limite"
            id="fechaLimite"
            value="<?php echo e($fecha_limite); ?>"
            min="<?php echo e($fecha); ?>"
            required
        >
    </label>

    <p class="nota">
        El material deberá devolverse a más tardar en la fecha límite indicada.
    </p>

    <button type="submit">Guardar préstamo</button>
    <a href="lista.php">Cancelar</a>

</form>

<p class="nota">
    ¿No aparece el alumno? Comprueba que esté registrado y activo en
    <a href="alumnos.php">Alumnos</a>.
</p>

<script>
const campoBusqueda = document.getElementById('alumnoBusqueda');
const campoMatricula = document.getElementById('matriculaAlumno');
const sugerencias = document.getElementById('sugerenciasAlumnos');
const seleccionado = document.getElementById('alumnoSeleccionado');

const fechaPrestamo = document.getElementById('fechaPrestamo');
const fechaLimite = document.getElementById('fechaLimite');

let controladorBusqueda = null;

fechaPrestamo.addEventListener('change', function () {
    fechaLimite.min = fechaPrestamo.value;

    if (fechaLimite.value && fechaLimite.value < fechaPrestamo.value) {
        fechaLimite.value = fechaPrestamo.value;
    }
});

campoBusqueda.addEventListener('input', async function () {

    const texto = campoBusqueda.value.trim();

    campoMatricula.value = '';
    seleccionado.textContent = 'Selecciona un alumno de los resultados.';
    sugerencias.replaceChildren();

    if (texto.length < 2) {
        return;
    }

    if (controladorBusqueda) {
        controladorBusqueda.abort();
    }

    controladorBusqueda = new AbortController();

    try {

        const parametros = new URLSearchParams({ q: texto });

        const respuesta = await fetch(
            'buscar_alumnos.php?' + parametros.toString(),
            { signal: controladorBusqueda.signal }
        );

        if (!respuesta.ok) {
            throw new Error('Error en la búsqueda.');
        }

        const alumnos = await respuesta.json();

        if (alumnos.length === 0) {
            sugerencias.textContent = 'No se encontraron alumnos activos.';
            return;
        }

        alumnos.forEach(function (alumno) {

            const opcion = document.createElement('button');

            opcion.type = 'button';
            opcion.className = 'opcion-alumno';
            opcion.textContent =
                alumno.nombre + ' — ' +
                alumno.matricula + ' (' + alumno.grupo + ')';

            opcion.addEventListener('click', function () {

                campoBusqueda.value = alumno.nombre;
                campoMatricula.value = alumno.matricula;

                seleccionado.textContent =
                    'Alumno seleccionado: ' +
                    alumno.nombre + ' · Matrícula: ' +
                    alumno.matricula;

                sugerencias.replaceChildren();
            });

            sugerencias.appendChild(opcion);
        });

    } catch (error) {

        if (error.name !== 'AbortError') {
            sugerencias.textContent = 'No se pudo consultar a los alumnos.';
        }
    }
});

document.getElementById('formPrestamo').addEventListener('submit', function (evento) {

    if (!campoMatricula.value) {
        evento.preventDefault();
        alert('Primero busca y selecciona un alumno.');
        campoBusqueda.focus();
        return;
    }

    if (
        !fechaPrestamo.value ||
        !fechaLimite.value ||
        fechaLimite.value < fechaPrestamo.value
    ) {
        evento.preventDefault();
        alert('Revisa las fechas del préstamo y de devolución.');
    }
});
</script>

<?php require 'pie.php'; ?>
