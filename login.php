

<?php
/**
 * login.php
 * Inicio de sesión con roles.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

$usuario = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $usuario = trim($_POST['usuario'] ?? '');
    $clave = $_POST['clave'] ?? '';

    $sql = $conexion->prepare(
        'SELECT id, usuario, clave, rol
         FROM usuarios
         WHERE usuario = ?'
    );

    $sql->execute([$usuario]);
    $fila = $sql->fetch(PDO::FETCH_ASSOC);

    if ($fila && password_verify($clave, $fila['clave'])) {

        session_regenerate_id(true);

        $_SESSION['usuario'] = $fila['usuario'];
        $_SESSION['rol'] = $fila['rol'] ?: 'consulta';

        registrar_bitacora(
            $conexion,
            'Inicio de sesión',
            'El usuario inició sesión correctamente.'
        );

        header('Location: lista.php');
        exit;

    } else {

        registrar_bitacora(
            $conexion,
            'Intento fallido',
            'Intento de acceso con el usuario: ' . $usuario
        );

        $error = 'Usuario o contraseña incorrectos.';
    }
}

$titulo = 'Acceso';
require 'encabezado.php';
?>

<h1>Acceso</h1>

<?php if ($error !== '') { ?>
    <p class="error"><?php echo e($error); ?></p>
<?php } ?>

<form method="post" action="login.php" class="formulario">

    <label>Usuario
        <input
            type="text"
            name="usuario"
            value="<?php echo e($usuario); ?>"
            required
        >
    </label>

    <label>Contraseña
        <input
            type="password"
            name="clave"
            required
        >
    </label>

    <button type="submit">Entrar</button>

</form>

<?php require 'pie.php'; ?>
