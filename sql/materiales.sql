-- ==========================================================
-- materiales.sql · CAMBIO 1 · Catálogo de materiales
-- Aplicación: Préstamo de material
-- ==========================================================

USE prestamos;

-- 1. Crear el catálogo
CREATE TABLE IF NOT EXISTS materiales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE,
    categoria VARCHAR(50) NOT NULL,
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo'
);

-- 2. Incorporar al catálogo los materiales que ya existen
INSERT IGNORE INTO materiales (nombre, categoria)
SELECT DISTINCT material, 'General'
FROM prestamos
WHERE material IS NOT NULL AND material <> '';

-- 3. Relacionar los préstamos con el catálogo
ALTER TABLE prestamos
ADD COLUMN material_id INT NULL;

UPDATE prestamos p
INNER JOIN materiales m ON m.nombre = p.material
SET p.material_id = m.id;

-- 4. Crear la llave foránea
ALTER TABLE prestamos
ADD CONSTRAINT fk_prestamo_material
FOREIGN KEY (material_id)
REFERENCES materiales(id)
ON UPDATE CASCADE
ON DELETE RESTRICT;