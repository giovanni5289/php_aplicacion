
<?php
/**
 * estadisticas.php
 * Estadísticas generales del laboratorio.
 */

require 'config.php';
require 'conexion.php';
require 'funciones.php';

exigir_sesion();

// Préstamos por mes durante los últimos 6 meses.
$mensuales = $conexion->query(
    "SELECT DATE_FORMAT(fecha, '%Y-%m') AS mes,
            COUNT(*) AS total
     FROM prestamos
     WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
     GROUP BY DATE_FORMAT(fecha, '%Y-%m')
     ORDER BY mes"
)->fetchAll();

// Materiales más solicitados.
$materiales = $conexion->query(
    "SELECT material, COUNT(*) AS total
     FROM prestamos
     GROUP BY material
     ORDER BY total DESC, material ASC
     LIMIT 10"
)->fetchAll();

// Grupos con más préstamos.
$grupos = $conexion->query(
    "SELECT a.grupo, COUNT(p.id) AS total
     FROM prestamos p
     JOIN alumnos a ON a.matricula = p.matricula
     GROUP BY a.grupo
     ORDER BY total DESC, a.grupo ASC
     LIMIT 10"
)->fetchAll();

$maxMes = 1;
foreach ($mensuales as $fila) {
    $maxMes = max($maxMes, (int) $fila['total']);
}

$maxMaterial = 1;
foreach ($materiales as $fila) {
    $maxMaterial = max($maxMaterial, (int) $fila['total']);
}

$maxGrupo = 1;
foreach ($grupos as $fila) {
    $maxGrupo = max($maxGrupo, (int) $fila['total']);
}

$titulo = 'Estadísticas';
require 'encabezado.php';
?>

<h1>Estadísticas del laboratorio</h1>

<p class="nota">
    Resumen de la actividad de préstamos registrada en el sistema.
</p>

<h2>Préstamos por mes</h2>

<?php if (!$mensuales) { ?>

    <p class="nota">Todavía no hay datos suficientes.</p>

<?php } else { ?>

    <div class="estadisticas-lista">
        <?php foreach ($mensuales as $fila) { ?>

            <?php
            $ancho = round(
                ((int) $fila['total'] / $maxMes) * 100,
                1
            );
            ?>

            <div class="estadistica-item">
                <div class="estadistica-texto">
                    <strong><?php echo e($fila['mes']); ?></strong>
                    <span><?php echo e($fila['total']); ?> préstamo(s)</span>
                </div>

                <div class="barra-fondo">
                    <div
                        class="barra-valor"
                        style="width: <?php echo $ancho; ?>%;"
                    ></div>
                </div>
            </div>

        <?php } ?>
    </div>

<?php } ?>

<h2>Materiales más solicitados</h2>

<?php if (!$materiales) { ?>

    <p class="nota">No hay materiales registrados en préstamos.</p>

<?php } else { ?>

    <div class="estadisticas-lista">
        <?php foreach ($materiales as $fila) { ?>

            <?php
            $ancho = round(
                ((int) $fila['total'] / $maxMaterial) * 100,
                1
            );
            ?>

            <div class="estadistica-item">
                <div class="estadistica-texto">
                    <strong><?php echo e($fila['material']); ?></strong>
                    <span><?php echo e($fila['total']); ?> préstamo(s)</span>
                </div>

                <div class="barra-fondo">
                    <div
                        class="barra-valor"
                        style="width: <?php echo $ancho; ?>%;"
                    ></div>
                </div>
            </div>

        <?php } ?>
    </div>

<?php } ?>

<h2>Préstamos por grupo</h2>

<?php if (!$grupos) { ?>

    <p class="nota">No hay grupos con préstamos registrados.</p>

<?php } else { ?>

    <div class="estadisticas-lista">
        <?php foreach ($grupos as $fila) { ?>

            <?php
            $ancho = round(
                ((int) $fila['total'] / $maxGrupo) * 100,
                1
            );
            ?>

            <div class="estadistica-item">
                <div class="estadistica-texto">
                    <strong><?php echo e($fila['grupo']); ?></strong>
                    <span><?php echo e($fila['total']); ?> préstamo(s)</span>
                </div>

                <div class="barra-fondo">
                    <div
                        class="barra-valor"
                        style="width: <?php echo $ancho; ?>%;"
                    ></div>
                </div>
            </div>

        <?php } ?>
    </div>

<?php } ?>

<p>
    <a href="reportes.php">Consultar reportes detallados</a>
</p>

<?php require 'pie.php'; ?>
