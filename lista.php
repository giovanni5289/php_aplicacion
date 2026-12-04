
<?php
/**
 * lista.php
 * Consulta de préstamos con permisos por rol.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_sesion();

$rolActual = $_SESSION['rol'] ?? 'consulta';

$puedeDevolver = in_array(
    $rolActual,
    ['admin', 'encargado'],
    true
);

$puedeEliminar = $rolActual === 'admin';

$busca = trim($_GET['busca'] ?? '');
$filtro = $_GET['filtro'] ?? '';

$sql = "SELECT p.*,
               a.nombre,
               a.grupo,
               CASE
                   WHEN p.estado = 'prestado'
                        AND p.fecha_limite < CURDATE()
                   THEN 'vencido'
                   ELSE p.estado
               END AS estado_visual
        FROM prestamos p
        JOIN alumnos a ON a.matricula = p.matricula";

$condiciones = [];
$parametros = [];

if ($filtro === 'vencidos') {
    $condiciones[] = "p.estado = 'prestado'
                      AND p.fecha_limite IS NOT NULL
                      AND p.fecha_limite < CURDATE()";
}

if ($busca !== '') {

    if (matricula_valida($busca)) {

        $condiciones[] = 'p.matricula = ?';
        $parametros[] = $busca;

    } else {

        $condiciones[] = '(p.material LIKE ? OR a.nombre LIKE ?)';
        $parametros[] = '%' . $busca . '%';
        $parametros[] = '%' . $busca . '%';
    }
}

if ($condiciones) {
    $sql .= ' WHERE ' . implode(' AND ', $condiciones);
}

$sql .= ' ORDER BY p.id DESC';

$consulta = $conexion->prepare($sql);
$consulta->execute($parametros);
$prestamos = $consulta->fetchAll();

// Total de préstamos por alumno.
$por_alumno = [];

$resumen = $conexion->query(
    'SELECT matricula, COUNT(*) AS total
     FROM prestamos
     GROUP BY matricula'
);

foreach ($resumen as $fila) {
    $por_alumno[$fila['matricula']] = $fila['total'];
}

$avisos = [
    'registrado' => 'Préstamo registrado correctamente.',
    'devuelto'   => 'Préstamo marcado como devuelto.',
    'eliminado'  => 'Préstamo eliminado.',
    'noexiste'   => 'Ese préstamo no existe.'
];

$aviso = $_GET['aviso'] ?? '';

$titulo = 'Préstamos';
require 'encabezado.php';
?>

<h1>Préstamos registrados</h1>

<?php if (isset($avisos[$aviso])) { ?>
    <p class="ok"><?php echo e($avisos[$aviso]); ?></p>
<?php } ?>

<form method="get" action="lista.php" class="buscador">

    <input
        type="search"
        name="busca"
        placeholder="Material, alumno o matrícula"
        value="<?php echo e($busca); ?>"
    >

    <?php if ($filtro === 'vencidos') { ?>
        <input type="hidden" name="filtro" value="vencidos">
    <?php } ?>

    <button type="submit">Buscar</button>

</form>

<div class="filtros-prestamos">

    <a
        href="lista.php"
        class="<?php echo $filtro === '' ? 'filtro-activo' : ''; ?>"
    >
        Todos los préstamos
    </a>

    <a
        href="lista.php?filtro=vencidos"
        class="<?php echo $filtro === 'vencidos' ? 'filtro-activo' : ''; ?>"
    >
        Ver vencidos
    </a>

</div>

<p><?php echo count($prestamos); ?> resultado(s).</p>

<?php if (!$prestamos) { ?>

    <p class="nota">No hay préstamos que mostrar.</p>

<?php } else { ?>

<div class="tabla">
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Material</th>
            <th>Matrícula</th>
            <th>Alumno</th>
            <th>Préstamos del alumno</th>
            <th>Grupo</th>
            <th>Fecha</th>
            <th>Fecha límite</th>
            <th>Fecha de devolución</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>

    <tbody>

        <?php foreach ($prestamos as $prestamo) { ?>

            <tr class="<?php echo $prestamo['estado_visual'] === 'vencido'
                ? 'fila-vencida'
                : ''; ?>">

                <td><?php echo e($prestamo['id']); ?></td>

                <td><?php echo e($prestamo['material']); ?></td>

                <td><?php echo e($prestamo['matricula']); ?></td>

                <td><?php echo e($prestamo['nombre']); ?></td>

                <td>
                    <?php echo e(
                        $por_alumno[$prestamo['matricula']] ?? 0
                    ); ?>
                </td>

                <td><?php echo e($prestamo['grupo']); ?></td>

                <td><?php echo e($prestamo['fecha']); ?></td>

                <td>
                    <?php echo $prestamo['fecha_limite']
                        ? e($prestamo['fecha_limite'])
                        : 'Sin fecha'; ?>
                </td>

                <td>
                    <?php echo $prestamo['fecha_devolucion']
                        ? e($prestamo['fecha_devolucion'])
                        : 'Pendiente'; ?>
                </td>

                <td class="<?php echo e($prestamo['estado_visual']); ?>">
                    <?php
                    echo $prestamo['estado_visual'] === 'vencido'
                        ? 'VENCIDO'
                        : e($prestamo['estado_visual']);
                    ?>
                </td>

                <td class="acciones">

                    <?php if (
                        $puedeDevolver &&
                        $prestamo['estado'] === 'prestado'
                    ) { ?>

                        <form method="post" action="devolver.php">
                            <input
                                type="hidden"
                                name="id"
                                value="<?php echo e($prestamo['id']); ?>"
                            >

                            <button type="submit">Devolver</button>
                        </form>

                    <?php } ?>

                    <?php if ($puedeEliminar) { ?>

                        <a href="eliminar.php?id=<?php echo e($prestamo['id']); ?>">
                            Eliminar
                        </a>

                    <?php } ?>

                    <?php if (
                        !$puedeDevolver &&
                        !$puedeEliminar
                    ) { ?>
                        <span class="nota">Solo consulta</span>
                    <?php } ?>

                </td>

            </tr>

        <?php } ?>

    </tbody>
</table>
</div>

<?php } ?>

<?php require 'pie.php'; ?>
