<?php
/**
 * config.php · La configuración de la aplicación en UN solo lugar.
 *
 * Todas las páginas lo cargan primero:  require 'config.php';
 * Define el nombre, la versión y el entorno; el registro de errores;
 * los datos de conexión a MySQL y el inicio de la sesión.
 * ÚNICA diferencia entre carpetas: APP_ENTORNO ('desarrollo' o 'produccion').
 *
 * @package PrestamoMaterial
 * @author  Equipo OTS · 5AM PRG · CBTIS 200
 * @version 1.2
 * @since   0.2
 */
/**
 * archivo.php · Qué es, en una sola frase.
 *
 * Recibe: … (si recibe GET o POST)
 * Usa las tablas: … (si usa la base de datos)
 *
 * @package PrestamoMaterial
 * @author  Equipo ___ · 5AM PRG · CBTIS 200
 * @version 1.2
 * @since   _._
 */
// ===== SECCIÓN 1 · CONSTANTES DE LA APLICACIÓN =====
define('APP_NOMBRE',  'Préstamo de material');
define('APP_VERSION', '1.2');                   // antes 1.1 · documentación del código
define('APP_ENTORNO', 'desarrollo');            // carpeta prestamos-dev; en prestamos: 'produccion'

// ===== SECCIÓN 2 · REGISTRO DE ERRORES (paso 2) =====
// En producción el usuario NO ve los errores;
// se guardan en logs/errores.log para que el equipo los revise.
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/logs/errores.log');

// ===== SECCIÓN 3 · MOSTRAR U OCULTAR ERRORES (paso 2) =====
// Decisión: un error en pantalla puede mostrar rutas y nombres de archivos
 // a cualquier visitante. Por eso en producción se ocultan.
if (APP_ENTORNO == 'produccion') {
    ini_set('display_errors', '0');
} else {
    ini_set('display_errors', '1');
}

// ===== SECCIÓN 4 · PARÁMETROS DE CONEXIÓN (paso 3) =====
// Son los de XAMPP recién instalado. En un servidor real cambian,
// y por eso viven aquí: solo se corrigen en ESTE archivo.
define('DB_HOST',    '127.0.0.1:3308');   // dónde está MySQL (esta misma PC)
define('DB_NOMBRE',  'prestamos');   // la base que crea sql/estructura.sql
define('DB_USUARIO', 'root');        // usuario de MySQL en XAMPP
define('DB_CLAVE',   '');            // en XAMPP root no tiene contraseña

// ===== SECCIÓN 5 · SESIÓN (paso 9) =====
// La sesión permite que el servidor RECUERDE quién entró, de una página a otra.
// Debe iniciarse antes de que la página escriba cualquier cosa.
session_start();
