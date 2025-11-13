-- SOLUCIÓN ALTERNATIVA - INSTALACIÓN MISKY
-- Si el hash no funciona, usa este script

-- 1. Eliminar y recrear base de datos
DROP DATABASE IF EXISTS misky_vet;
CREATE DATABASE misky_vet CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE misky_vet;

-- 2. Crear tabla de usuarios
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

-- 3. Crear tabla de mascotas
CREATE TABLE mascotas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    especie VARCHAR(50) NOT NULL,
    raza VARCHAR(100),
    fecha_nacimiento DATE,
    edad_anos INT,
    edad_meses INT,
    sexo ENUM('Macho', 'Hembra') NOT NULL,
    peso DECIMAL(5,2),
    color VARCHAR(100),
    foto VARCHAR(255),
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

-- 4. Crear tabla de consultas IA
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

-- 5. NOTA IMPORTANTE:
-- Después de ejecutar este script, ve a:
-- http://localhost/misky/crear_admin.php
-- Para crear el usuario admin automáticamente
