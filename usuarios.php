
<?php
/**
 * usuarios.php
 * Administración de usuarios y roles.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_permiso('admin');

$error = '';
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {

        $usuario = trim($_POST['usuario'] ?? '');
        $clave = $_POST['clave'] ?? '';
        $rol = $_POST['rol'] ?? '';

        if (
            $usuario === '' ||
            strlen($usuario) > 100 ||
            strlen($clave) < 8 ||
            !in_array($rol, ['admin', 'encargado', 'consulta'], true)
        ) {
            $error = 'Revisa los datos. La contraseña debe tener al menos 8 caracteres.';
        } else {

            $sql = $conexion->prepare(
                'SELECT COUNT(*) FROM usuarios WHERE usuario = ?'
            );

            $sql->execute([$usuario]);

            if ($sql->fetchColumn() > 0) {

                $error = 'Ese nombre de usuario ya existe.';

            } else {

                $hash = password_hash($clave, PASSWORD_DEFAULT);

                $sql = $conexion->prepare(
                    'INSERT INTO usuarios (usuario, clave, rol)
                     VALUES (?, ?, ?)'
                );

                $sql->execute([$usuario, $hash, $rol]);

                registrar_bitacora(
                    $conexion,
                    'Creación de usuario',
                    'Se creó el usuario ' . $usuario .
                    ' con rol ' . $rol
                );

                $mensaje = 'Usuario creado correctamente.';
            }
        }

    } elseif ($accion === 'cambiar_rol') {

        $id = (int) ($_POST['id'] ?? 0);
        $nuevoRol = $_POST['rol'] ?? '';

        if (!in_array($nuevoRol, ['admin', 'encargado', 'consulta'], true)) {

            $error = 'El rol seleccionado no es válido.';

        } else {

            $sql = $conexion->prepare(
                'SELECT id, usuario, rol FROM usuarios WHERE id = ?'
            );

            $sql->execute([$id]);
            $objetivo = $sql->fetch();

            if (!$objetivo) {

                $error = 'No se encontró el usuario.';

            } elseif (
                $objetivo['usuario'] === $_SESSION['usuario'] &&
                $nuevoRol !== 'admin'
            ) {

                $error = 'No puedes quitarte tu propio rol de administrador.';

            } else {

                // Comprobar que no se elimine el último administrador.
                if ($objetivo['rol'] === 'admin' && $nuevoRol !== 'admin') {

                    $totalAdmins = $conexion->query(
                        "SELECT COUNT(*) FROM usuarios WHERE rol = 'admin'"
                    )->fetchColumn();

                    if ($totalAdmins <= 1) {
                        $error = 'Debe existir al menos un administrador.';
                    }
                }

                if ($error === '') {

                    $sql = $conexion->prepare(
                        'UPDATE usuarios SET rol = ? WHERE id = ?'
                    );

                    $sql->execute([$nuevoRol, $id]);

                    registrar_bitacora(
                        $conexion,
                        'Cambio de rol',
                        'Usuario ' . $objetivo['usuario'] .
                        ': ' . $objetivo['rol'] .
                        ' a ' . $nuevoRol
                    );

                    $mensaje = 'Rol actualizado correctamente.';
                }
            }
        }
    }
}

$usuarios = $conexion->query(
    'SELECT id, usuario, rol FROM usuarios ORDER BY usuario'
)->fetchAll();

$titulo = 'Administrar usuarios';
require 'encabezado.php';
?>

<h1>Administrar usuarios</h1>

<?php if ($error !== '') { ?>
    <p class="error"><?php echo e($error); ?></p>
<?php } ?>

<?php if ($mensaje !== '') { ?>
    <p class="nota"><?php echo e($mensaje); ?></p>
<?php } ?>

<h2>Crear usuario</h2>

<form method="post" class="formulario">

    <input type="hidden" name="accion" value="crear">

    <label>Nombre de usuario
        <input type="text" name="usuario" maxlength="100" required>
    </label>

    <label>Contraseña
        <input type="password" name="clave" minlength="8" required>
    </label>

    <label>Rol
        <select name="rol" required>
            <option value="consulta">Solo consulta</option>
            <option value="encargado">Encargado</option>
            <option value="admin">Administrador</option>
        </select>
    </label>

    <button type="submit">Crear usuario</button>
</form>

<h2>Usuarios registrados</h2>

<div class="tabla-contenedor">
<table>
    <thead>
        <tr>
            <th>Usuario</th>
            <th>Rol actual</th>
            <th>Cambiar rol</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($usuarios as $u) { ?>
            <tr>
                <td><?php echo e($u['usuario']); ?></td>

                <td><?php echo e($u['rol']); ?></td>

                <td>
                    <form method="post">
                        <input
                            type="hidden"
                            name="accion"
                            value="cambiar_rol"
                        >

                        <input
                            type="hidden"
                            name="id"
                            value="<?php echo e($u['id']); ?>"
                        >

                        <select name="rol">
                            <option value="admin"
                                <?php echo $u['rol'] === 'admin' ? 'selected' : ''; ?>>
                                Administrador
                            </option>

                            <option value="encargado"
                                <?php echo $u['rol'] === 'encargado' ? 'selected' : ''; ?>>
                                Encargado
                            </option>

                            <option value="consulta"
                                <?php echo $u['rol'] === 'consulta' ? 'selected' : ''; ?>>
                                Solo consulta
                            </option>
                        </select>

                        <button type="submit">Guardar</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
    </tbody>
</table>
</div>

<?php require 'pie.php'; ?>
