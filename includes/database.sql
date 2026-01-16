-- panel-m2m/database.sql

-- Crear base de datos
CREATE DATABASE IF NOT EXISTS panel_m2m;
USE panel_m2m;

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    rol ENUM('admin', 'supervisor', 'operador') DEFAULT 'operador',
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_rol (rol),
    INDEX idx_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de chips
CREATE TABLE chips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chip_id VARCHAR(100) UNIQUE NOT NULL,
    numero_telefono VARCHAR(20),
    estado ENUM('activo', 'inactivo', 'suspendido', 'bloqueado') DEFAULT 'inactivo',
    operador VARCHAR(50),
    plan VARCHAR(100),
    consumo_mb DECIMAL(10,2) DEFAULT 0,
    limite_mb DECIMAL(10,2) DEFAULT 1024,
    fecha_activacion DATE,
    usuario_id INT NULL,
    last_sync TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_chip_id (chip_id),
    INDEX idx_estado (estado),
    INDEX idx_operador (operador),
    INDEX idx_usuario (usuario_id),
    plan_code VARCHAR(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    plan_name VARCHAR(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de acciones de chips
CREATE TABLE acciones_chips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chip_id INT NOT NULL,
    usuario_id INT NOT NULL,
    accion VARCHAR(50) NOT NULL,
    motivo TEXT,
    datos_anteriores TEXT,
    respuesta_api TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (chip_id) REFERENCES chips(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_chip_accion (chip_id, accion),
    INDEX idx_usuario_accion (usuario_id, created_at),
    INDEX idx_fecha (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de configuración del sistema
CREATE TABLE config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clave VARCHAR(100) UNIQUE NOT NULL,
    valor TEXT,
    descripcion VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_clave (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar configuración inicial
INSERT INTO config (clave, valor, descripcion) VALUES
('api_key_m2m', '7692daad-5156-4b3c-9af8-b0e6b15dbf14', 'API Key para M2M Center'),
('sync_interval', '3600', 'Intervalo de sincronización en segundos'),
('max_consumo_alert', '80', 'Porcentaje de consumo para alertar'),
('notify_email', 'admin@empresa.com', 'Email para notificaciones');

-- Insertar usuario administrador por defecto
-- NOTA DE SEGURIDAD:
-- No se inserta un usuario administrador por defecto por razones de seguridad.
-- Para crear el primer usuario, se recomienda utilizar un script de instalación
-- o ejecutar una inserción manual en la base de datos con una contraseña segura
-- generada mediante password_hash('TuContraseñaSegura', PASSWORD_DEFAULT).
--
-- EJEMPLO DE INSERCIÓN MANUAL:
-- INSERT INTO usuarios (email, password, nombre, rol) VALUES
-- ('admin@tuempresa.com', 'hash_de_tu_contraseña', 'Administrador', 'admin');