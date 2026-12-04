
-- =========================================================
-- fecha_limite.sql · CAMBIO 3
-- Agrega fechas límite y fechas reales de devolución.
-- Ejecutar UNA sola vez en la base de datos prestamos.
-- =========================================================

USE prestamos;

ALTER TABLE prestamos
ADD COLUMN fecha_limite DATE NULL AFTER fecha,
ADD COLUMN fecha_devolucion DATE NULL AFTER fecha_limite;
