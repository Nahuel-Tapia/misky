-- Script para crear las tablas de Citas y Recordatorios
-- Sistema MISKY - IA Veterinaria

USE misky_vet;

-- =============================================
-- TABLA: citas
-- Gestión de turnos y citas veterinarias
-- =============================================
CREATE TABLE IF NOT EXISTS citas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mascota_id INT NOT NULL,
    usuario_id INT NOT NULL,
    veterinario_id INT NULL,
    fecha_hora DATETIME NOT NULL,
    motivo TEXT NOT NULL,
    tipo_cita ENUM('consulta', 'vacunacion', 'cirugia', 'control', 'emergencia', 'estetica', 'otro') DEFAULT 'consulta',
    estado ENUM('pendiente', 'confirmada', 'en_curso', 'completada', 'cancelada', 'no_asistio') DEFAULT 'pendiente',
    duracion_minutos INT DEFAULT 30,
    observaciones TEXT NULL,
    consultorio VARCHAR(50) NULL,
    recordatorio_enviado BOOLEAN DEFAULT FALSE,
    consulta_creada BOOLEAN DEFAULT FALSE,
    consulta_id INT NULL,
    motivo_cancelacion TEXT NULL,
    creado_por INT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (mascota_id) REFERENCES mascotas(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (veterinario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    FOREIGN KEY (consulta_id) REFERENCES consultas_ia(id) ON DELETE SET NULL,
    FOREIGN KEY (creado_por) REFERENCES usuarios(id),
    
    INDEX idx_fecha (fecha_hora),
    INDEX idx_estado (estado),
    INDEX idx_veterinario (veterinario_id),
    INDEX idx_usuario (usuario_id),
    INDEX idx_mascota (mascota_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLA: recordatorios
-- Sistema de recordatorios automáticos
-- =============================================
CREATE TABLE IF NOT EXISTS recordatorios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    mascota_id INT NULL,
    tipo ENUM('cita', 'vacuna', 'medicamento', 'control', 'general', 'cumpleanos') NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    descripcion TEXT NULL,
    fecha_recordatorio DATETIME NOT NULL,
    repetir ENUM('ninguno', 'diario', 'semanal', 'mensual', 'anual') DEFAULT 'ninguno',
    prioridad ENUM('baja', 'media', 'alta', 'urgente') DEFAULT 'media',
    estado ENUM('pendiente', 'enviado', 'visto', 'completado', 'cancelado') DEFAULT 'pendiente',
    
    -- Vinculación con otros módulos
    cita_id INT NULL,
    consulta_id INT NULL,
    
    -- Configuración de notificación
    notificar_con_antelacion_dias INT DEFAULT 1,
    enviado BOOLEAN DEFAULT FALSE,
    fecha_envio DATETIME NULL,
    visto BOOLEAN DEFAULT FALSE,
    fecha_visto DATETIME NULL,
    
    -- Notas adicionales
    notas TEXT NULL,
    
    creado_por INT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (mascota_id) REFERENCES mascotas(id) ON DELETE CASCADE,
    FOREIGN KEY (cita_id) REFERENCES citas(id) ON DELETE CASCADE,
    FOREIGN KEY (consulta_id) REFERENCES consultas_ia(id) ON DELETE CASCADE,
    FOREIGN KEY (creado_por) REFERENCES usuarios(id),
    
    INDEX idx_fecha (fecha_recordatorio),
    INDEX idx_usuario (usuario_id),
    INDEX idx_estado (estado),
    INDEX idx_tipo (tipo),
    INDEX idx_mascota (mascota_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- Insertar datos de ejemplo
-- =============================================

-- Ejemplo de cita (ajustar IDs según tu base de datos)
-- INSERT INTO citas (mascota_id, usuario_id, veterinario_id, fecha_hora, motivo, tipo_cita, estado, creado_por)
-- VALUES (1, 1, 1, '2025-11-15 10:00:00', 'Control de rutina', 'consulta', 'confirmada', 1);

-- Ejemplo de recordatorio
-- INSERT INTO recordatorios (usuario_id, mascota_id, tipo, titulo, descripcion, fecha_recordatorio, prioridad, creado_por)
-- VALUES (1, 1, 'vacuna', 'Vacuna antirrábica', 'Recordatorio para aplicar refuerzo de vacuna antirrábica', '2025-11-20 09:00:00', 'alta', 1);

-- =============================================
-- Consultas útiles para verificación
-- =============================================

-- Ver todas las citas
-- SELECT c.*, m.nombre as mascota, u.username as propietario, v.username as veterinario
-- FROM citas c
-- LEFT JOIN mascotas m ON c.mascota_id = m.id
-- LEFT JOIN usuarios u ON c.usuario_id = u.id
-- LEFT JOIN usuarios v ON c.veterinario_id = v.id
-- ORDER BY c.fecha_hora DESC;

-- Ver todos los recordatorios pendientes
-- SELECT r.*, m.nombre as mascota, u.username as usuario
-- FROM recordatorios r
-- LEFT JOIN mascotas m ON r.mascota_id = m.id
-- LEFT JOIN usuarios u ON r.usuario_id = u.id
-- WHERE r.estado = 'pendiente' AND r.fecha_recordatorio >= NOW()
-- ORDER BY r.fecha_recordatorio ASC;

-- Ver estadísticas de citas
-- SELECT 
--     estado,
--     COUNT(*) as total,
--     tipo_cita
-- FROM citas
-- GROUP BY estado, tipo_cita
-- ORDER BY estado, tipo_cita;

COMMIT;
