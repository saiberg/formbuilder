-- Script para agregar el rol "superuser"
-- Este rol tendrá acceso completo al sistema (IdRole = 3)

USE sistema_formularios;

-- Insertar el nuevo rol "superuser"
INSERT INTO roles (IdRole, NombreRole, Descripcion, activo) VALUES
(3, 'Superuser', 'Usuario con acceso completo al sistema', 1)
ON DUPLICATE KEY UPDATE 
    NombreRole = 'Superuser',
    Descripcion = 'Usuario con acceso completo al sistema',
    activo = 1;

-- Nota: Si ya existe un rol con IdRole = 3, se actualizará con los valores correctos

