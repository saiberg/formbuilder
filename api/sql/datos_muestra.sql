-- Datos de muestra para Sistema de Formularios Dinámicos
-- Este script inserta datos de ejemplo para probar el dashboard y otras funcionalidades
-- IMPORTANTE: Este script debe ejecutarse después de crear la base de datos con database.sql

USE sistema_formularios;

-- Deshabilitar temporalmente las verificaciones de claves foráneas para evitar problemas
SET FOREIGN_KEY_CHECKS = 0;

-- Variables para almacenar IDs de formularios
SET @id_formulario_clientes = NULL;
SET @id_formulario_orden = NULL;
SET @id_formulario_encuesta = NULL;

-- ============================================
-- USUARIOS ADICIONALES
-- ============================================
-- Nota: Las contraseñas están hasheadas con password_hash('password', PASSWORD_DEFAULT)
-- Todas las contraseñas son: "password"

INSERT INTO usuarios (owner, clave, NombreUsuario, IdRole, max_campos_maestro, max_campos_detalle) VALUES
('jperez', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Juan Pérez', 2, 15, 30),
('mgarcia', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'María García', 2, 20, 40),
('rlopez', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Roberto López', 2, 10, 25);

-- ============================================
-- FORMULARIOS DE EJEMPLO
-- ============================================
-- Formulario 1: Registro de Clientes
INSERT INTO formularios (iduser, nombre, descripcion, layout) VALUES
(1, 'Registro de Clientes', 'Formulario para registrar información de clientes nuevos', 'vertical');
SET @id_formulario_clientes = LAST_INSERT_ID();

-- Formulario 2: Orden de Compra
INSERT INTO formularios (iduser, nombre, descripcion, layout) VALUES
(1, 'Orden de Compra', 'Formulario para gestionar órdenes de compra con productos', 'horizontal');
SET @id_formulario_orden = LAST_INSERT_ID();

-- Formulario 3: Encuesta de Satisfacción
INSERT INTO formularios (iduser, nombre, descripcion, layout) VALUES
(1, 'Encuesta de Satisfacción', 'Formulario para recopilar opiniones de clientes sobre nuestros servicios', 'vertical');
SET @id_formulario_encuesta = LAST_INSERT_ID();

-- ============================================
-- CAMPOS MAESTRO - Formulario 1: Registro de Clientes
-- ============================================
INSERT INTO campos_formulario_maestro (idformulario, nombre_campo, etiqueta, tipo_campo, requerido, orden) VALUES
(@id_formulario_clientes, 'nombre_cliente', 'Nombre del Cliente', 'texto', 1, 1),
(@id_formulario_clientes, 'email_cliente', 'Email', 'email', 1, 2),
(@id_formulario_clientes, 'telefono_cliente', 'Teléfono', 'texto', 0, 3),
(@id_formulario_clientes, 'direccion_cliente', 'Dirección', 'textarea', 0, 4),
(@id_formulario_clientes, 'fecha_registro', 'Fecha de Registro', 'fecha', 1, 5),
(@id_formulario_clientes, 'tipo_cliente', 'Tipo de Cliente', 'select', 1, 6);

-- Opciones para el campo select
UPDATE campos_formulario_maestro 
SET opciones = '["Individual","Empresa","Institucional"]' 
WHERE idformulario = @id_formulario_clientes 
AND nombre_campo = 'tipo_cliente';

-- ============================================
-- CAMPOS DETALLE - Formulario 1: Registro de Clientes
-- ============================================
-- (Este formulario no tiene campos detalle)

-- ============================================
-- CAMPOS MAESTRO - Formulario 2: Orden de Compra
-- ============================================
INSERT INTO campos_formulario_maestro (idformulario, nombre_campo, etiqueta, tipo_campo, requerido, orden) VALUES
(@id_formulario_orden, 'numero_orden', 'Número de Orden', 'texto', 1, 1),
(@id_formulario_orden, 'fecha_orden', 'Fecha de Orden', 'fecha', 1, 2),
(@id_formulario_orden, 'cliente', 'Cliente', 'texto', 1, 3),
(@id_formulario_orden, 'vendedor', 'Vendedor', 'texto', 0, 4),
(@id_formulario_orden, 'observaciones', 'Observaciones', 'textarea', 0, 5);

-- ============================================
-- CAMPOS DETALLE - Formulario 2: Orden de Compra
-- ============================================
INSERT INTO campos_formulario_detalle (idformulario, nombre_campo, etiqueta, tipo_campo, requerido, orden, validacion) VALUES
(@id_formulario_orden, 'producto', 'Producto', 'texto', 1, 1, NULL),
(@id_formulario_orden, 'cantidad', 'Cantidad', 'numero', 1, 2, NULL),
(@id_formulario_orden, 'precio_unitario', 'Precio Unitario', 'numero', 1, 3, NULL),
(@id_formulario_orden, 'subtotal', 'Subtotal', 'calculado', 0, 4, '{"formula":"{cantidad} * {precio_unitario}"}');

-- ============================================
-- CAMPOS MAESTRO - Formulario 3: Encuesta de Satisfacción
-- ============================================
INSERT INTO campos_formulario_maestro (idformulario, nombre_campo, etiqueta, tipo_campo, requerido, orden) VALUES
(@id_formulario_encuesta, 'nombre_encuestado', 'Nombre', 'texto', 1, 1),
(@id_formulario_encuesta, 'email_encuestado', 'Email', 'email', 1, 2),
(@id_formulario_encuesta, 'calificacion_general', 'Calificación General', 'select', 1, 3),
(@id_formulario_encuesta, 'recomendaria', '¿Recomendaría nuestro servicio?', 'select', 1, 4),
(@id_formulario_encuesta, 'comentarios', 'Comentarios Adicionales', 'textarea', 0, 5);

-- Opciones para los campos select
UPDATE campos_formulario_maestro 
SET opciones = '["1 - Muy Malo","2 - Malo","3 - Regular","4 - Bueno","5 - Excelente"]' 
WHERE idformulario = @id_formulario_encuesta 
AND nombre_campo = 'calificacion_general';

UPDATE campos_formulario_maestro 
SET opciones = '["Sí","No","Tal vez"]' 
WHERE idformulario = @id_formulario_encuesta 
AND nombre_campo = 'recomendaria';

-- ============================================
-- REGISTROS DE EJEMPLO - Formulario 1: Registro de Clientes
-- ============================================

-- Registro 1
INSERT INTO registros_maestro (idformulario, iduser, fecha_registro) VALUES
(@id_formulario_clientes, 1, '2024-01-15 10:30:00');
SET @id_registro_1 = LAST_INSERT_ID();

INSERT INTO datos_maestro (idregistro, idcampo, valor) 
SELECT @id_registro_1, idcampo, 'Carlos Rodríguez' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'nombre_cliente'
UNION ALL SELECT @id_registro_1, idcampo, 'carlos.rodriguez@email.com' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'email_cliente'
UNION ALL SELECT @id_registro_1, idcampo, '+34 600 123 456' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'telefono_cliente'
UNION ALL SELECT @id_registro_1, idcampo, 'Calle Mayor 123, Madrid' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'direccion_cliente'
UNION ALL SELECT @id_registro_1, idcampo, '2024-01-15' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'fecha_registro'
UNION ALL SELECT @id_registro_1, idcampo, 'Individual' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'tipo_cliente';

-- Registro 2
INSERT INTO registros_maestro (idformulario, iduser, fecha_registro) VALUES
(@id_formulario_clientes, 1, '2024-01-20 14:45:00');
SET @id_registro_2 = LAST_INSERT_ID();

INSERT INTO datos_maestro (idregistro, idcampo, valor) 
SELECT @id_registro_2, idcampo, 'Tech Solutions S.L.' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'nombre_cliente'
UNION ALL SELECT @id_registro_2, idcampo, 'contacto@techsolutions.es' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'email_cliente'
UNION ALL SELECT @id_registro_2, idcampo, '+34 900 555 789' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'telefono_cliente'
UNION ALL SELECT @id_registro_2, idcampo, 'Avenida de la Innovación 45, Barcelona' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'direccion_cliente'
UNION ALL SELECT @id_registro_2, idcampo, '2024-01-20' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'fecha_registro'
UNION ALL SELECT @id_registro_2, idcampo, 'Empresa' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'tipo_cliente';

-- Registro 3
INSERT INTO registros_maestro (idformulario, iduser, fecha_registro) VALUES
(@id_formulario_clientes, 1, '2024-02-05 09:15:00');
SET @id_registro_3 = LAST_INSERT_ID();

INSERT INTO datos_maestro (idregistro, idcampo, valor) 
SELECT @id_registro_3, idcampo, 'Ana Martínez' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'nombre_cliente'
UNION ALL SELECT @id_registro_3, idcampo, 'ana.martinez@email.com' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'email_cliente'
UNION ALL SELECT @id_registro_3, idcampo, '+34 666 888 999' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'telefono_cliente'
UNION ALL SELECT @id_registro_3, idcampo, 'Plaza del Sol 7, Valencia' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'direccion_cliente'
UNION ALL SELECT @id_registro_3, idcampo, '2024-02-05' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'fecha_registro'
UNION ALL SELECT @id_registro_3, idcampo, 'Individual' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_clientes AND nombre_campo = 'tipo_cliente';

-- ============================================
-- REGISTROS DE EJEMPLO - Formulario 2: Orden de Compra
-- ============================================

-- Registro 1
INSERT INTO registros_maestro (idformulario, iduser, fecha_registro) VALUES
(@id_formulario_orden, 1, '2024-01-18 11:20:00');
SET @id_registro_orden_1 = LAST_INSERT_ID();

INSERT INTO datos_maestro (idregistro, idcampo, valor) 
SELECT @id_registro_orden_1, idcampo, 'ORD-2024-001' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_orden AND nombre_campo = 'numero_orden'
UNION ALL SELECT @id_registro_orden_1, idcampo, '2024-01-18' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_orden AND nombre_campo = 'fecha_orden'
UNION ALL SELECT @id_registro_orden_1, idcampo, 'Carlos Rodríguez' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_orden AND nombre_campo = 'cliente'
UNION ALL SELECT @id_registro_orden_1, idcampo, 'Juan Pérez' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_orden AND nombre_campo = 'vendedor'
UNION ALL SELECT @id_registro_orden_1, idcampo, 'Orden urgente, entregar antes del 25 de enero' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_orden AND nombre_campo = 'observaciones';

-- Detalle del Registro 1 - Producto 1
INSERT INTO registros_detalle (idregistro, fecha_registro) VALUES
(@id_registro_orden_1, '2024-01-18 11:20:00');
SET @id_registro_detalle_orden_1_1 = LAST_INSERT_ID();

INSERT INTO datos_detalle (idregistro_detalle, idcampo, valor) 
SELECT @id_registro_detalle_orden_1_1, idcampo, 'Laptop Dell XPS 15' FROM campos_formulario_detalle WHERE idformulario = @id_formulario_orden AND nombre_campo = 'producto'
UNION ALL SELECT @id_registro_detalle_orden_1_1, idcampo, '2' FROM campos_formulario_detalle WHERE idformulario = @id_formulario_orden AND nombre_campo = 'cantidad'
UNION ALL SELECT @id_registro_detalle_orden_1_1, idcampo, '1299.99' FROM campos_formulario_detalle WHERE idformulario = @id_formulario_orden AND nombre_campo = 'precio_unitario';
-- Nota: El campo 'subtotal' es calculado y se calculará automáticamente como {cantidad} * {precio_unitario}

-- Detalle del Registro 1 - Producto 2
INSERT INTO registros_detalle (idregistro, fecha_registro) VALUES
(@id_registro_orden_1, '2024-01-18 11:20:00');
SET @id_registro_detalle_orden_1_2 = LAST_INSERT_ID();

INSERT INTO datos_detalle (idregistro_detalle, idcampo, valor) 
SELECT @id_registro_detalle_orden_1_2, idcampo, 'Mouse Logitech MX Master' FROM campos_formulario_detalle WHERE idformulario = @id_formulario_orden AND nombre_campo = 'producto'
UNION ALL SELECT @id_registro_detalle_orden_1_2, idcampo, '2' FROM campos_formulario_detalle WHERE idformulario = @id_formulario_orden AND nombre_campo = 'cantidad'
UNION ALL SELECT @id_registro_detalle_orden_1_2, idcampo, '89.99' FROM campos_formulario_detalle WHERE idformulario = @id_formulario_orden AND nombre_campo = 'precio_unitario';
-- Nota: El campo 'subtotal' es calculado y se calculará automáticamente como {cantidad} * {precio_unitario}

-- Registro 2
INSERT INTO registros_maestro (idformulario, iduser, fecha_registro) VALUES
(@id_formulario_orden, 1, '2024-02-10 16:30:00');
SET @id_registro_orden_2 = LAST_INSERT_ID();

INSERT INTO datos_maestro (idregistro, idcampo, valor) 
SELECT @id_registro_orden_2, idcampo, 'ORD-2024-002' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_orden AND nombre_campo = 'numero_orden'
UNION ALL SELECT @id_registro_orden_2, idcampo, '2024-02-10' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_orden AND nombre_campo = 'fecha_orden'
UNION ALL SELECT @id_registro_orden_2, idcampo, 'Tech Solutions S.L.' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_orden AND nombre_campo = 'cliente'
UNION ALL SELECT @id_registro_orden_2, idcampo, 'María García' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_orden AND nombre_campo = 'vendedor'
UNION ALL SELECT @id_registro_orden_2, idcampo, 'Pedido corporativo con descuento por volumen' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_orden AND nombre_campo = 'observaciones';

-- Detalle del Registro 2 - Producto 1
INSERT INTO registros_detalle (idregistro, fecha_registro) VALUES
(@id_registro_orden_2, '2024-02-10 16:30:00');
SET @id_registro_detalle_orden_2_1 = LAST_INSERT_ID();

INSERT INTO datos_detalle (idregistro_detalle, idcampo, valor) 
SELECT @id_registro_detalle_orden_2_1, idcampo, 'Monitor LG 27" 4K' FROM campos_formulario_detalle WHERE idformulario = @id_formulario_orden AND nombre_campo = 'producto'
UNION ALL SELECT @id_registro_detalle_orden_2_1, idcampo, '5' FROM campos_formulario_detalle WHERE idformulario = @id_formulario_orden AND nombre_campo = 'cantidad'
UNION ALL SELECT @id_registro_detalle_orden_2_1, idcampo, '399.99' FROM campos_formulario_detalle WHERE idformulario = @id_formulario_orden AND nombre_campo = 'precio_unitario';
-- Nota: El campo 'subtotal' es calculado y se calculará automáticamente como {cantidad} * {precio_unitario}

-- Detalle del Registro 2 - Producto 2
INSERT INTO registros_detalle (idregistro, fecha_registro) VALUES
(@id_registro_orden_2, '2024-02-10 16:30:00');
SET @id_registro_detalle_orden_2_2 = LAST_INSERT_ID();

INSERT INTO datos_detalle (idregistro_detalle, idcampo, valor) 
SELECT @id_registro_detalle_orden_2_2, idcampo, 'Teclado Mecánico RGB' FROM campos_formulario_detalle WHERE idformulario = @id_formulario_orden AND nombre_campo = 'producto'
UNION ALL SELECT @id_registro_detalle_orden_2_2, idcampo, '5' FROM campos_formulario_detalle WHERE idformulario = @id_formulario_orden AND nombre_campo = 'cantidad'
UNION ALL SELECT @id_registro_detalle_orden_2_2, idcampo, '149.99' FROM campos_formulario_detalle WHERE idformulario = @id_formulario_orden AND nombre_campo = 'precio_unitario';
-- Nota: El campo 'subtotal' es calculado y se calculará automáticamente como {cantidad} * {precio_unitario}

-- Detalle del Registro 2 - Producto 3
INSERT INTO registros_detalle (idregistro, fecha_registro) VALUES
(@id_registro_orden_2, '2024-02-10 16:30:00');
SET @id_registro_detalle_orden_2_3 = LAST_INSERT_ID();

INSERT INTO datos_detalle (idregistro_detalle, idcampo, valor) 
SELECT @id_registro_detalle_orden_2_3, idcampo, 'Webcam Logitech C920' FROM campos_formulario_detalle WHERE idformulario = @id_formulario_orden AND nombre_campo = 'producto'
UNION ALL SELECT @id_registro_detalle_orden_2_3, idcampo, '10' FROM campos_formulario_detalle WHERE idformulario = @id_formulario_orden AND nombre_campo = 'cantidad'
UNION ALL SELECT @id_registro_detalle_orden_2_3, idcampo, '79.99' FROM campos_formulario_detalle WHERE idformulario = @id_formulario_orden AND nombre_campo = 'precio_unitario';
-- Nota: El campo 'subtotal' es calculado y se calculará automáticamente como {cantidad} * {precio_unitario}

-- ============================================
-- REGISTROS DE EJEMPLO - Formulario 3: Encuesta de Satisfacción
-- ============================================

-- Registro 1
INSERT INTO registros_maestro (idformulario, iduser, fecha_registro) VALUES
(@id_formulario_encuesta, 1, '2024-01-25 13:00:00');
SET @id_registro_encuesta_1 = LAST_INSERT_ID();

INSERT INTO datos_maestro (idregistro, idcampo, valor) 
SELECT @id_registro_encuesta_1, idcampo, 'Luis Fernández' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'nombre_encuestado'
UNION ALL SELECT @id_registro_encuesta_1, idcampo, 'luis.fernandez@email.com' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'email_encuestado'
UNION ALL SELECT @id_registro_encuesta_1, idcampo, '5 - Excelente' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'calificacion_general'
UNION ALL SELECT @id_registro_encuesta_1, idcampo, 'Sí' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'recomendaria'
UNION ALL SELECT @id_registro_encuesta_1, idcampo, 'El servicio fue excepcional, muy recomendable.' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'comentarios';

-- Registro 2
INSERT INTO registros_maestro (idformulario, iduser, fecha_registro) VALUES
(@id_formulario_encuesta, 1, '2024-02-01 15:30:00');
SET @id_registro_encuesta_2 = LAST_INSERT_ID();

INSERT INTO datos_maestro (idregistro, idcampo, valor) 
SELECT @id_registro_encuesta_2, idcampo, 'Sofía Ramírez' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'nombre_encuestado'
UNION ALL SELECT @id_registro_encuesta_2, idcampo, 'sofia.ramirez@email.com' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'email_encuestado'
UNION ALL SELECT @id_registro_encuesta_2, idcampo, '4 - Bueno' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'calificacion_general'
UNION ALL SELECT @id_registro_encuesta_2, idcampo, 'Sí' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'recomendaria'
UNION ALL SELECT @id_registro_encuesta_2, idcampo, 'Buen servicio, pero podría mejorar en tiempos de respuesta.' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'comentarios';

-- Registro 3
INSERT INTO registros_maestro (idformulario, iduser, fecha_registro) VALUES
(@id_formulario_encuesta, 1, '2024-02-08 10:15:00');
SET @id_registro_encuesta_3 = LAST_INSERT_ID();

INSERT INTO datos_maestro (idregistro, idcampo, valor) 
SELECT @id_registro_encuesta_3, idcampo, 'Pedro Sánchez' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'nombre_encuestado'
UNION ALL SELECT @id_registro_encuesta_3, idcampo, 'pedro.sanchez@email.com' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'email_encuestado'
UNION ALL SELECT @id_registro_encuesta_3, idcampo, '3 - Regular' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'calificacion_general'
UNION ALL SELECT @id_registro_encuesta_3, idcampo, 'Tal vez' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'recomendaria'
UNION ALL SELECT @id_registro_encuesta_3, idcampo, 'El servicio cumple, pero hay áreas de mejora.' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'comentarios';

-- Registro 4
INSERT INTO registros_maestro (idformulario, iduser, fecha_registro) VALUES
(@id_formulario_encuesta, 1, '2024-02-12 11:45:00');
SET @id_registro_encuesta_4 = LAST_INSERT_ID();

INSERT INTO datos_maestro (idregistro, idcampo, valor) 
SELECT @id_registro_encuesta_4, idcampo, 'Laura Torres' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'nombre_encuestado'
UNION ALL SELECT @id_registro_encuesta_4, idcampo, 'laura.torres@email.com' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'email_encuestado'
UNION ALL SELECT @id_registro_encuesta_4, idcampo, '5 - Excelente' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'calificacion_general'
UNION ALL SELECT @id_registro_encuesta_4, idcampo, 'Sí' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'recomendaria'
UNION ALL SELECT @id_registro_encuesta_4, idcampo, 'Excelente atención al cliente y productos de calidad.' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'comentarios';

-- Registro 5
INSERT INTO registros_maestro (idformulario, iduser, fecha_registro) VALUES
(@id_formulario_encuesta, 1, '2024-02-15 14:20:00');
SET @id_registro_encuesta_5 = LAST_INSERT_ID();

INSERT INTO datos_maestro (idregistro, idcampo, valor) 
SELECT @id_registro_encuesta_5, idcampo, 'Miguel Ángel' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'nombre_encuestado'
UNION ALL SELECT @id_registro_encuesta_5, idcampo, 'miguel.angel@email.com' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'email_encuestado'
UNION ALL SELECT @id_registro_encuesta_5, idcampo, '4 - Bueno' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'calificacion_general'
UNION ALL SELECT @id_registro_encuesta_5, idcampo, 'Sí' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'recomendaria'
UNION ALL SELECT @id_registro_encuesta_5, idcampo, 'Satisfecho con el servicio recibido.' FROM campos_formulario_maestro WHERE idformulario = @id_formulario_encuesta AND nombre_campo = 'comentarios';

-- Habilitar nuevamente las verificaciones de claves foráneas
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- NOTAS
-- ============================================
-- Este script inserta:
-- - 3 usuarios adicionales (jperez, mgarcia, rlopez)
-- - 3 formularios de ejemplo con diferentes propósitos
-- - Campos maestro y detalle para cada formulario
-- - Múltiples registros con datos realistas
-- 
-- Todas las contraseñas son: "password"
-- 
-- IMPORTANTE: Este script usa variables de sesión de MySQL para manejar
-- correctamente las claves foráneas. Asegúrate de ejecutarlo completo en una
-- sola transacción para que las variables funcionen correctamente.
-- 
-- Para ejecutar este script:
-- mysql -u root -p sistema_formularios < api/sql/datos_muestra.sql
-- O ejecutarlo desde phpMyAdmin

