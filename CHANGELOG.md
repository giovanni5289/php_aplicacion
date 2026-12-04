# Historial de cambios · Préstamo de material

 Aquí se anota **qué cambió en cada versión y por qué**. Lo más nuevo va arriba.

 Cómo se lee cada versión:

 - **Motivo:** el requerimiento, el defecto o la solicitud que se atendió.
 - **Agregado:** algo que antes no existía.
 - **Cambiado:** algo que ya existía y ahora funciona distinto.
 - **Seguridad:** algo que protege la aplicación o los datos.

 Versiones: el primer número cambia cuando la aplicación ya se puede usar completa (1.0); el segundo,
con cada avance o mantenimiento.
 ---

 ## [1.2] · Documentación del código · Noviembre 2026
**Motivo:** Actividad 12 · Paso D1. Que cualquiera entienda y pueda instalar la aplicación dentro de
un año.

 ### Agregado
 - `README.md`: requisitos, instalación, configuración, estructura de carpetas, base de datos y
decisiones técnicas.
 - `CHANGELOG.md`: este historial.
 - Encabezado `/** ... */` con `@package`, `@author`, `@version` y `@since` en cada archivo PHP;
datos de versión en `estilos.css` y en los guiones `sql/`.
 - Comentarios de documentación con `@param` y `@return` en `e()`, `exigir_sesion()` y
`matricula_valida()`.
 - 8 comentarios **AJUSTE** con el problema y la solución en `funciones.php`, `nuevo.php`,
`lista.php` y `eliminar.php`.

 ### Cambiado
 - `config.php`: el encabezado decía Paso 3 · versión 0.3 (ya no era cierto); sus secciones ahora se
llaman `SECCIÓN n` como en las demás páginas.
 - `lista.php`: la variable `$p` se llama `$prestamo`; `alumnos.php`: `$a` se llama `$alumno`.
 - `nuevo.php`: sangría y alineación uniformes en `$errores`.

 &gt; La aplicación funciona **igual** que en la 1.1: solo cambiaron comentarios, nombres y documentos.

 ---

## [1.1] · Mantenimiento: matrícula del alumno · Noviembre 2026

 **Motivo:** Solicitud de cambio **SC-01** (mantenimiento perfectivo). Nuevo **RF-07**; cambia **RF-
01**.

 ### Agregado
 - Tabla `alumnos` (`matricula CHAR(14) PRIMARY KEY`) y pantalla `alumnos.php`.
 - Función `matricula_valida()` en `funciones.php`.
 - Migración en dos partes: `migracion_1_expandir.sql` y `migracion_2_cerrar.sql` (llave foránea
`fk_prestamo_alumno`).

 ### Cambiado
 - `nuevo.php` pide la matrícula y revisa que el alumno exista.
 - `lista.php` une préstamos y alumnos con `JOIN`, busca exacto por matrícula y agrupa por matrícula.
 - `eliminar.php` muestra el nombre con `JOIN`.

 ### Pruebas
 - Regresión: 33 casos (CP-01 a CP-33), 33 Aprobado.

 ---

 ## [1.0] · Acceso, devolver y eliminar · Octubre 2026

 **Motivo:** Paso 9 · RF-05 y RF-06. Primera versión completa publicada en producción.

 ### Agregado
 - `login.php`, `salir.php` y `usuarios.sql` (usuario `admin`).
 - `eliminar.php` con pantalla de confirmación.

 ### Seguridad
 - `exigir_sesion()` en cada pantalla que captura o modifica (caso CP-16).
 - Contraseñas con `password_hash()` / `password_verify()`.
 - Eliminar solo por POST y revisar `rowCount()`.

 ---
