-- SCRIPT RÁPIDO DE INSTALACIÓN MISKY
-- Ejecuta todo este código en phpMyAdmin

-- 1. Eliminar base de datos si existe (para empezar limpio)
DROP DATABASE IF EXISTS misky_vet;

-- 2. Crear base de datos
CREATE DATABASE misky_vet CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE misky_vet;

-- 3. Crear tabla de usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso DATETIME,
    activo BOOLEAN DEFAULT TRUE,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Crear tabla de mascotas (versión actualizada)
CREATE TABLE mascotas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    especie VARCHAR(50) NOT NULL COMMENT 'Perro, Gato, Ave, Reptil, etc.',
    raza VARCHAR(100),
    fecha_nacimiento DATE,
    edad_anos INT,
    edad_meses INT,
    sexo ENUM('Macho', 'Hembra') NOT NULL,
    peso DECIMAL(5,2) COMMENT 'Peso en kg',
    color VARCHAR(100),
    foto VARCHAR(255) COMMENT 'Ruta de la foto',
    microchip VARCHAR(50),
    esterilizado BOOLEAN DEFAULT FALSE,
    alergias TEXT,
    enfermedades_previas TEXT,
    observaciones TEXT,
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
    ultima_modificacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_usuario (usuario_id),
    INDEX idx_especie (especie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Crear tabla de consultas IA
CREATE TABLE consultas_ia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    mascota_id INT,
    sintomas TEXT NOT NULL,
    diagnostico_ia TEXT,
    recomendaciones TEXT,
    fecha_consulta DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (mascota_id) REFERENCES mascotas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. INSERTAR USUARIO ADMIN
-- Usuario: admin
-- Contraseña: admin123
INSERT INTO usuarios (username, email, password) VALUES 
('admin', 'admin@misky.vet', '$2y$10$3euPcmQFCiblsZeEu5s7p.z5a6xbMXW9h4h0xXGD0C9MXWb4GGGf.');

-- 7. Insertar usuario de prueba adicional
-- Usuario: demo
-- Contraseña: demo123
INSERT INTO usuarios (username, email, password) VALUES 
('demo', 'demo@misky.vet', '$2y$10$3euPcmQFCiblsZeEu5s7p.z5a6xbMXW9h4h0xXGD0C9MXWb4GGGf.');

-- ¡LISTO! Base de datos configurada
