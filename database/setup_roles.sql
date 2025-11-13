-- Sistema de Roles Dinámico para MISKY
USE misky_vet;

-- 1. Crear tabla de roles
CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    nombre_display VARCHAR(100) NOT NULL,
    descripcion TEXT,
    permisos JSON,
    color VARCHAR(20) DEFAULT '#4ec9b0',
    icono VARCHAR(50) DEFAULT '👤',
    activo BOOLEAN DEFAULT TRUE,
    es_sistema BOOLEAN DEFAULT FALSE,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_nombre (nombre),
    INDEX idx_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Insertar roles del sistema (no se pueden eliminar)
INSERT INTO roles (nombre, nombre_display, descripcion, permisos, color, icono, es_sistema) VALUES
('admin', 'Administrador', 'Control total del sistema, gestión de usuarios y roles', 
'{"usuarios": ["crear", "editar", "eliminar", "ver"], "mascotas": ["crear", "editar", "eliminar", "ver"], "consultas": ["crear", "editar", "eliminar", "ver"], "roles": ["crear", "editar", "eliminar", "ver"], "reportes": ["ver", "exportar"]}',
'#ff6b6b', '👑', TRUE),

('veterinario', 'Veterinario', 'Profesional médico con acceso a consultas y diagnósticos',
'{"usuarios": ["ver"], "mascotas": ["ver", "editar"], "consultas": ["crear", "editar", "ver"], "reportes": ["ver"]}',
'#4ec9b0', '👨‍⚕️', TRUE),

('usuario', 'Usuario', 'Propietario de mascotas con acceso básico',
'{"mascotas": ["crear", "editar", "ver"], "consultas": ["ver"]}',
'#74c0fc', '👤', TRUE);

-- 3. Modificar tabla usuarios para usar roles por ID
ALTER TABLE usuarios 
DROP COLUMN IF EXISTS rol;

ALTER TABLE usuarios 
ADD COLUMN rol_id INT DEFAULT NULL AFTER activo,
ADD FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE SET NULL;

-- 4. Asignar roles a usuarios existentes
UPDATE usuarios SET rol_id = (SELECT id FROM roles WHERE nombre = 'admin') WHERE username = 'admin';
UPDATE usuarios SET rol_id = (SELECT id FROM roles WHERE nombre = 'usuario') WHERE rol_id IS NULL;

-- 5. Crear tabla de auditoría de cambios de roles
CREATE TABLE IF NOT EXISTS auditoria_roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    rol_anterior_id INT,
    rol_nuevo_id INT,
    cambiado_por INT NOT NULL,
    fecha_cambio DATETIME DEFAULT CURRENT_TIMESTAMP,
    motivo TEXT,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (rol_anterior_id) REFERENCES roles(id) ON DELETE SET NULL,
    FOREIGN KEY (rol_nuevo_id) REFERENCES roles(id) ON DELETE SET NULL,
    FOREIGN KEY (cambiado_por) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_usuario (usuario_id),
    INDEX idx_fecha (fecha_cambio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Verificar instalación
SELECT 'Tabla roles creada' as mensaje;
SELECT * FROM roles;

SELECT 'Usuarios actualizados con roles' as mensaje;
SELECT u.id, u.username, u.email, r.nombre_display as rol 
FROM usuarios u 
LEFT JOIN roles r ON u.rol_id = r.id;

SELECT 'Sistema de roles instalado correctamente' as mensaje;
