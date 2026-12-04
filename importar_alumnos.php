
<?php
/**
 * importar_alumnos.php · Importación de alumnos mediante CSV.
 * CAMBIO 2.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_sesion();

$mensaje = '';
$errores = [];
$insertados = 0;
$omitidos = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_FILES['archivo']) ||
        $_FILES['archivo']['error'] !== UPLOAD_ERR_OK
    ) {
        $errores[] = 'Selecciona un archivo CSV válido.';
    } elseif ($_FILES['archivo']['size'] > 2 * 1024 * 1024) {
        $errores[] = 'El archivo no debe superar 2 MB.';
    } else {
        $archivo = fopen($_FILES['archivo']['tmp_name'], 'r');

        if ($archivo === false) {
            $errores[] = 'No se pudo leer el archivo.';
        } else {
            try {
                $conexion->beginTransaction();

                $insertar = $conexion->prepare(
                    "INSERT INTO alumnos
                     (matricula, nombre, grupo, estado)
                     VALUES (?, ?, ?, 'activo')"
                );

                $numero_fila = 0;

                while (($datos = fgetcsv($archivo, 1000, ',')) !== false) {
                    $numero_fila++;

                    if (count($datos) < 3) {
                        $omitidos++;
                        continue;
                    }

                    $matricula = trim($datos[0]);
                    $nombre = trim($datos[1]);
                    $grupo = trim($datos[2]);

                    // Permitir una primera fila de encabezados
                    if (
                        $numero_fila === 1 &&
                        strtolower($matricula) === 'matricula'
                    ) {
                        continue;
                    }

                    if (
                        !matricula_valida($matricula) ||
                        $nombre === '' ||
                        mb_strlen($nombre) > 80 ||
                        $grupo === '' ||
                        mb_strlen($grupo) > 10
                    ) {
                        $omitidos++;
                        continue;
                    }

                    try {
                        $insertar->execute([
                            $matricula,
                            $nombre,
                            $grupo
                        ]);
                        $insertados++;
                    } catch (PDOException $e) {
                        // Una matrícula repetida se omite
                        $omitidos++;
                    }
                }

                fclose($archivo);
                $conexion->commit();

                $mensaje = "Importación terminada. Registrados: $insertados. Omitidos: $omitidos.";

            } catch (Throwable $e) {
                if ($conexion->inTransaction()) {
                    $conexion->rollBack();
                }

                if (is_resource($archivo)) {
                    fclose($archivo);
                }

                $errores[] = 'Ocurrió un problema durante la importación.';
                error_log('Error al importar alumnos: ' . $e->getMessage());
            }
        }
    }
}

$titulo = 'Importar alumnos';
require 'encabezado.php';
?>

<h1>Importar alumnos desde CSV</h1>

<p>
    Selecciona un archivo CSV con las columnas
    matrícula, nombre y grupo.
</p>

<p class="nota">
    Las matrículas deben tener 14 dígitos.
    Los registros repetidos o con datos inválidos se omitirán.
    Límite: 2 MB.
</p>

<?php if ($mensaje !== '') { ?>
    <p class="ok"><?php echo e($mensaje); ?></p>
<?php } ?>

<?php if ($errores) { ?>
    <div class="error">
        <ul>
            <?php foreach ($errores as $error) { ?>
                <li><?php echo e($error); ?></li>
            <?php } ?>
        </ul>
    </div>
<?php } ?>

<form
    method="post"
    action="importar_alumnos.php"
    enctype="multipart/form-data"
    class="formulario"
>
    <label>Archivo CSV
        <input
            type="file"
            name="archivo"
            accept=".csv,text/csv"
            required
        >
    </label>

    <button type="submit">Importar alumnos</button>
    <a href="alumnos.php">Regresar a alumnos</a>
</form>

<?php require 'pie.php'; ?>
