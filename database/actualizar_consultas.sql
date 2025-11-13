-- Actualización del sistema de consultas médicas
USE misky_vet;

-- 1. Agregar campo rol a usuarios
ALTER TABLE usuarios 
ADD COLUMN rol ENUM('usuario', 'medico', 'admin') DEFAULT 'usuario' AFTER activo;

-- 2. Actualizar tabla consultas_ia con campos médicos completos
ALTER TABLE consultas_ia
ADD COLUMN diagnostico_medico TEXT AFTER diagnostico_ia,
ADD COLUMN tratamiento TEXT AFTER diagnostico_medico,
ADD COLUMN medicamentos TEXT AFTER tratamiento,
ADD COLUMN proximo_control DATE AFTER medicamentos,
ADD COLUMN estado ENUM('pendiente', 'en_proceso', 'completada', 'seguimiento') DEFAULT 'pendiente' AFTER proximo_control,
ADD COLUMN prioridad ENUM('baja', 'media', 'alta', 'urgente') DEFAULT 'media' AFTER estado,
ADD COLUMN notas_medicas TEXT AFTER prioridad,
ADD COLUMN creado_por INT AFTER notas_medicas,
ADD COLUMN modificado_por INT AFTER creado_por,
ADD COLUMN fecha_modificacion DATETIME AFTER modificado_por,
ADD FOREIGN KEY (creado_por) REFERENCES usuarios(id) ON DELETE SET NULL,
ADD FOREIGN KEY (modificado_por) REFERENCES usuarios(id) ON DELETE SET NULL;

-- 3. Actualizar usuario admin existente a rol admin
UPDATE usuarios SET rol = 'admin' WHERE username = 'admin';

-- 4. Crear índices para mejorar rendimiento
CREATE INDEX idx_estado ON consultas_ia(estado);
CREATE INDEX idx_prioridad ON consultas_ia(prioridad);
CREATE INDEX idx_fecha ON consultas_ia(fecha_consulta);

-- 5. Verificar cambios
SELECT 'Tabla usuarios actualizada' as mensaje;
DESCRIBE usuarios;

SELECT 'Tabla consultas_ia actualizada' as mensaje;
DESCRIBE consultas_ia;

SELECT 'Usuario admin actualizado' as mensaje;
SELECT id, username, email, rol FROM usuarios WHERE username = 'admin';
