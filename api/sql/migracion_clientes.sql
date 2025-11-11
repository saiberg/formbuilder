-- Script de migración para agregar sistema de clientes
-- Este script actualiza bases de datos existentes para incluir la funcionalidad de clientes
-- Ejecutar este script si ya tienes una base de datos en uso

USE sistema_formularios;

-- Paso 1: Verificar si existe la tabla clientes con la estructura antigua (con iduser)
-- Si existe, necesitamos eliminarla y recrearla
SET @existe_tabla_clientes = (
    SELECT COUNT(*) 
    FROM information_schema.tables 
    WHERE table_schema = 'sistema_formularios' 
    AND table_name = 'clientes'
);

SET @tiene_iduser = (
    SELECT COUNT(*) 
    FROM information_schema.columns 
    WHERE table_schema = 'sistema_formularios' 
    AND table_name = 'clientes' 
    AND column_name = 'iduser'
);

-- Si la tabla existe con la estructura antigua, eliminarla
SET @sql = IF(@existe_tabla_clientes > 0 AND @tiene_iduser > 0,
    'DROP TABLE IF EXISTS clientes',
    'SELECT "No se necesita eliminar la tabla clientes" AS mensaje'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Paso 2: Crear la tabla clientes con la nueva estructura (sin iduser)
CREATE TABLE IF NOT EXISTS clientes (
    idcliente INT AUTO_INCREMENT PRIMARY KEY,
    rutcliente VARCHAR(20) NOT NULL,
    nombre VARCHAR(200) NOT NULL,
    telefono VARCHAR(50),
    direccion TEXT,
    activo TINYINT(1) DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_rut (rutcliente),
    INDEX idx_activo (activo),
    UNIQUE KEY unique_rut (rutcliente)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Paso 3: Crear cliente por defecto si no existe
INSERT IGNORE INTO clientes (idcliente, rutcliente, nombre, telefono, direccion, activo)
VALUES (1, '00000000-0', 'Cliente Sistema', NULL, NULL, 1);

-- Paso 4: Verificar si la columna idcliente ya existe en usuarios
SET @existe_idcliente = (
    SELECT COUNT(*) 
    FROM information_schema.columns 
    WHERE table_schema = 'sistema_formularios' 
    AND table_name = 'usuarios' 
    AND column_name = 'idcliente'
);

-- Paso 5: Si no existe la columna idcliente, agregarla como nullable primero
SET @sql = IF(@existe_idcliente = 0,
    'ALTER TABLE usuarios ADD COLUMN idcliente INT NULL AFTER iduser',
    'SELECT "La columna idcliente ya existe" AS mensaje'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Paso 6: Asignar el cliente por defecto (idcliente = 1) a todos los usuarios que no tengan cliente asignado
UPDATE usuarios 
SET idcliente = 1 
WHERE idcliente IS NULL;

-- Paso 7: Hacer la columna idcliente NOT NULL
SET @sql = IF(@existe_idcliente = 0,
    'ALTER TABLE usuarios MODIFY COLUMN idcliente INT NOT NULL',
    'SELECT "La columna idcliente ya es NOT NULL o no se modificó" AS mensaje'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Paso 8: Verificar si existe la foreign key
SET @existe_fk = (
    SELECT COUNT(*) 
    FROM information_schema.table_constraints 
    WHERE table_schema = 'sistema_formularios' 
    AND table_name = 'usuarios' 
    AND constraint_name = 'usuarios_ibfk_1'
    AND constraint_type = 'FOREIGN KEY'
);

-- Paso 9: Agregar la foreign key si no existe
SET @sql = IF(@existe_fk = 0,
    'ALTER TABLE usuarios ADD CONSTRAINT usuarios_ibfk_1 FOREIGN KEY (idcliente) REFERENCES clientes(idcliente) ON DELETE CASCADE',
    'SELECT "La foreign key ya existe" AS mensaje'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Paso 10: Agregar índice en idcliente si no existe
SET @existe_idx = (
    SELECT COUNT(*) 
    FROM information_schema.statistics 
    WHERE table_schema = 'sistema_formularios' 
    AND table_name = 'usuarios' 
    AND index_name = 'idx_cliente'
);

SET @sql = IF(@existe_idx = 0,
    'ALTER TABLE usuarios ADD INDEX idx_cliente (idcliente)',
    'SELECT "El índice idx_cliente ya existe" AS mensaje'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Verificar que la migración fue exitosa
SELECT 
    'Migración completada' AS estado,
    (SELECT COUNT(*) FROM clientes) AS total_clientes,
    (SELECT COUNT(*) FROM usuarios WHERE idcliente IS NOT NULL) AS usuarios_con_cliente,
    (SELECT COUNT(*) FROM usuarios WHERE idcliente IS NULL) AS usuarios_sin_cliente;

