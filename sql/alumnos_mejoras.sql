-- ==========================================================
-- CAMBIO 2 · Gestión completa de alumnos
-- Agrega el estado activo/inactivo.
-- Ejecutar UNA SOLA VEZ.
-- ==========================================================

USE prestamos;

ALTER TABLE alumnos
ADD COLUMN estado ENUM('activo', 'inactivo')
NOT NULL DEFAULT 'activo';