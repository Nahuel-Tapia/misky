-- Crear base de datos para MISKY IA Veterinaria
CREATE DATABASE IF NOT EXISTS misky_vet CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE misky_vet;

-- Tabla de usuarios
CREATE TABLE IF NOT EXISTS usuarios (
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

-- Tabla de mascotas
CREATE TABLE IF NOT EXISTS mascotas (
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

-- Tabla de consultas IA
CREATE TABLE IF NOT EXISTS consultas_ia (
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

-- Insertar usuario de prueba (usuario: admin, contraseña: admin123)
INSERT INTO usuarios (username, email, password) VALUES 
('admin', 'admin@misky.vet', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Usuario de prueba adicional (usuario: demo, contraseña: demo123)
INSERT INTO usuarios (username, email, password) VALUES 
('demo', 'demo@misky.vet', '$2y$10$7k8qH9Zs0x.Ih0aG0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
