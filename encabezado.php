

<?php
/**
 * encabezado.php
 * Menú adaptado a los roles.
 */

require_once 'funciones.php';

$rolActual = $_SESSION['rol'] ?? 'consulta';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?php echo e($titulo); ?> · <?php echo APP_NOMBRE; ?>
    </title>

    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<nav>
    <strong><?php echo e(APP_NOMBRE); ?></strong>

    <a href="index.php">Inicio</a>
    <a href="lista.php">Préstamos</a>

    <?php if (in_array($rolActual, ['admin', 'encargado'], true)) { ?>
        <a href="nuevo.php">Nuevo</a>
    <?php } ?>

    <?php if ($rolActual === 'admin') { ?>
        <a href="estadisticas.php">Estadísticas</a>
        <a href="reportes.php">Reportes</a>
        <a href="materiales.php">Materiales</a>
        <a href="alumnos.php">Alumnos</a>
        <a href="usuarios.php">Usuarios</a>
        <a href="bitacora.php">Bitácora</a>
        <a href="requerimientos.php">Requerimientos</a>
        <a href="diagnostico.php">Diagnóstico</a>
    <?php } ?>

    <?php if (isset($_SESSION['usuario'])) { ?>

        <span class="usuario">
        <span class="usuario">
    Usuario: <?php echo e($_SESSION['usuario']); ?>

    <?php
    $nombresRoles = [
        'admin' => 'Administrador',
        'encargado' => 'Encargado',
        'consulta' => 'Solo consulta'
    ];
    ?>

    (<?php echo e($nombresRoles[$rolActual] ?? 'Usuario'); ?>)
</span>
        </span>

        <a href="salir.php">Salir</a>

    <?php } else { ?>

        <a href="login.php" class="usuario">Entrar</a>

    <?php } ?>
</nav>

<main>
