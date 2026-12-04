
<?php
/**
 * funciones.php
 * Funciones generales, sesiones, roles y bitácora.
 */

function e($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function exigir_sesion()
{
    if (!isset($_SESSION['usuario'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Comprueba que el usuario tenga uno de los roles permitidos.
 * Ejemplo: exigir_permiso('admin', 'encargado');
 */
function exigir_permiso(...$roles)
{
    exigir_sesion();

    $rol = $_SESSION['rol'] ?? 'consulta';

    if (!in_array($rol, $roles, true)) {
        http_response_code(403);
        exit('No tienes permiso para realizar esta acción.');
    }
}

/**
 * Registra una acción en la bitácora.
 */
function registrar_bitacora($conexion, $accion, $detalle = '')
{
    $usuario = $_SESSION['usuario'] ?? 'No identificado';

    $sql = $conexion->prepare(
        'INSERT INTO bitacora (usuario, accion, detalle)
         VALUES (?, ?, ?)'
    );

    $sql->execute([
        $usuario,
        $accion,
        $detalle
    ]);
}

function matricula_valida($texto)
{
    return strlen($texto) === 14 && ctype_digit($texto);
}
