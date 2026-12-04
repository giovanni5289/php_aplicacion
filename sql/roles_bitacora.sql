
USE prestamos;

-- Agregar columna de roles.
ALTER TABLE usuarios
ADD COLUMN rol ENUM('admin', 'encargado', 'consulta')
NOT NULL DEFAULT 'consulta';

-- El usuario admin será el administrador principal.
UPDATE usuarios
SET rol = 'admin'
WHERE usuario = 'admin';

-- Crear la bitácora.
CREATE TABLE IF NOT EXISTS bitacora (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(100) NOT NULL,
    accion VARCHAR(100) NOT NULL,
    detalle TEXT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_bitacora_usuario (usuario),
    INDEX idx_bitacora_fecha (fecha)
);

