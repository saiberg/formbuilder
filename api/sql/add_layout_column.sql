-- Script para agregar columna layout a la tabla formularios
-- Ejecutar este script para agregar la columna layout

USE sistema_formularios;

-- Verificar si la columna existe antes de agregarla
-- Si la columna ya existe, este script mostrará un error pero no afectará la base de datos
-- Si la columna no existe, se agregará correctamente

ALTER TABLE formularios 
ADD COLUMN layout VARCHAR(20) DEFAULT 'vertical' 
AFTER descripcion;

-- Actualizar formularios existentes a layout vertical por defecto
UPDATE formularios SET layout = 'vertical' WHERE layout IS NULL;

