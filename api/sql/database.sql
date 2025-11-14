-- Base de datos para Sistema de Formularios Dinámicos
CREATE DATABASE IF NOT EXISTS sistema_formularios CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistema_formularios;

-- Tabla de clientes (debe crearse antes que usuarios)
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

-- Tabla de usuarios
CREATE TABLE IF NOT EXISTS usuarios (
    iduser INT AUTO_INCREMENT PRIMARY KEY,
    idcliente INT NOT NULL,
    owner VARCHAR(100) NOT NULL UNIQUE,
    clave VARCHAR(255) NOT NULL,
    NombreUsuario VARCHAR(200),
    IdRole INT DEFAULT 2,
    max_campos_maestro INT DEFAULT 10,
    max_campos_detalle INT DEFAULT 20,
    activo TINYINT(1) DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (idcliente) REFERENCES clientes(idcliente) ON DELETE CASCADE,
    INDEX idx_cliente (idcliente),
    INDEX idx_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de roles
CREATE TABLE IF NOT EXISTS roles (
    IdRole INT AUTO_INCREMENT PRIMARY KEY,
    NombreRole VARCHAR(100) NOT NULL,
    Descripcion TEXT,
    activo TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de formularios
CREATE TABLE IF NOT EXISTS formularios (
    idformulario INT AUTO_INCREMENT PRIMARY KEY,
    iduser INT NOT NULL,
    nombre VARCHAR(200) NOT NULL,
    descripcion TEXT,
    activo TINYINT(1) DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (iduser) REFERENCES usuarios(iduser) ON DELETE CASCADE,
    INDEX idx_usuario (iduser),
    INDEX idx_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de campos del formulario (maestro)
CREATE TABLE IF NOT EXISTS campos_formulario_maestro (
    idcampo INT AUTO_INCREMENT PRIMARY KEY,
    idformulario INT NOT NULL,
    nombre_campo VARCHAR(100) NOT NULL,
    etiqueta VARCHAR(200) NOT NULL,
    tipo_campo VARCHAR(50) NOT NULL, -- texto, numero, fecha, select, textarea, email, etc.
    requerido TINYINT(1) DEFAULT 0,
    orden INT DEFAULT 0,
    opciones TEXT, -- Para campos tipo select, guardar JSON con opciones
    validacion TEXT, -- JSON con reglas de validación
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (idformulario) REFERENCES formularios(idformulario) ON DELETE CASCADE,
    INDEX idx_formulario (idformulario),
    INDEX idx_orden (orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de campos del formulario (detalle)
CREATE TABLE IF NOT EXISTS campos_formulario_detalle (
    idcampo INT AUTO_INCREMENT PRIMARY KEY,
    idformulario INT NOT NULL,
    nombre_campo VARCHAR(100) NOT NULL,
    etiqueta VARCHAR(200) NOT NULL,
    tipo_campo VARCHAR(50) NOT NULL,
    requerido TINYINT(1) DEFAULT 0,
    orden INT DEFAULT 0,
    opciones TEXT,
    validacion TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (idformulario) REFERENCES formularios(idformulario) ON DELETE CASCADE,
    INDEX idx_formulario (idformulario),
    INDEX idx_orden (orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de registros maestros
CREATE TABLE IF NOT EXISTS registros_maestro (
    idregistro INT AUTO_INCREMENT PRIMARY KEY,
    idformulario INT NOT NULL,
    iduser INT NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (idformulario) REFERENCES formularios(idformulario) ON DELETE CASCADE,
    FOREIGN KEY (iduser) REFERENCES usuarios(iduser) ON DELETE CASCADE,
    INDEX idx_formulario (idformulario),
    INDEX idx_usuario (iduser),
    INDEX idx_fecha (fecha_registro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de datos maestros (valores dinámicos)
CREATE TABLE IF NOT EXISTS datos_maestro (
    iddato INT AUTO_INCREMENT PRIMARY KEY,
    idregistro INT NOT NULL,
    idcampo INT NOT NULL,
    valor TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (idregistro) REFERENCES registros_maestro(idregistro) ON DELETE CASCADE,
    FOREIGN KEY (idcampo) REFERENCES campos_formulario_maestro(idcampo) ON DELETE CASCADE,
    INDEX idx_registro (idregistro),
    INDEX idx_campo (idcampo),
    UNIQUE KEY unique_registro_campo (idregistro, idcampo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de registros detalle
CREATE TABLE IF NOT EXISTS registros_detalle (
    idregistro_detalle INT AUTO_INCREMENT PRIMARY KEY,
    idregistro INT NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (idregistro) REFERENCES registros_maestro(idregistro) ON DELETE CASCADE,
    INDEX idx_registro (idregistro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de datos detalle (valores dinámicos)
CREATE TABLE IF NOT EXISTS datos_detalle (
    iddato INT AUTO_INCREMENT PRIMARY KEY,
    idregistro_detalle INT NOT NULL,
    idcampo INT NOT NULL,
    valor TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (idregistro_detalle) REFERENCES registros_detalle(idregistro_detalle) ON DELETE CASCADE,
    FOREIGN KEY (idcampo) REFERENCES campos_formulario_detalle(idcampo) ON DELETE CASCADE,
    INDEX idx_registro_detalle (idregistro_detalle),
    INDEX idx_campo (idcampo),
    UNIQUE KEY unique_registro_campo (idregistro_detalle, idcampo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar roles por defecto
INSERT INTO roles (IdRole, NombreRole, Descripcion) VALUES
(1, 'Administrador', 'Administrador con acceso a formularios y usuarios de su cliente'),
(2, 'Usuario', 'Usuario estándar con permisos limitados'),
(3, 'Superuser', 'Usuario con acceso completo al sistema');

-- Insertar cliente por defecto
INSERT INTO clientes (rutcliente, nombre, telefono, direccion) VALUES
('00000000-0', 'Cliente Sistema', NULL, NULL);

-- Insertar usuario administrador por defecto (asociado al cliente sistema)
INSERT INTO usuarios (idcliente, owner, clave, NombreUsuario, IdRole, max_campos_maestro, max_campos_detalle) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador', 1, 50, 100);
-- Contraseña por defecto: password

