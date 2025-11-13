<?php
session_start();

// Verificar sesión
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

require_once 'includes/permisos.php';

// Conexión a la base de datos
$conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$action = $_POST['action'] ?? '';

try {
    
    if ($action === 'crear') {
        // Validar que la mascota pertenezca al usuario
        $stmt_check = $conn->prepare("SELECT id FROM mascotas WHERE id = :mascota_id AND usuario_id = :user_id");
        $stmt_check->execute([
            ':mascota_id' => $_POST['mascota_id'],
            ':user_id' => $_SESSION['user_id']
        ]);
        
        if (!$stmt_check->fetch()) {
            $_SESSION['error'] = "No tienes permiso para crear citas para esta mascota.";
            header("Location: agregar_cita.php");
            exit();
        }
        
        // Insertar cita
        $stmt = $conn->prepare("
            INSERT INTO citas (
                mascota_id, usuario_id, veterinario_id, fecha_hora, motivo, 
                tipo_cita, duracion_minutos, observaciones, estado
            ) VALUES (
                :mascota_id, :usuario_id, :veterinario_id, :fecha_hora, :motivo,
                :tipo_cita, :duracion_minutos, :observaciones, 'pendiente'
            )
        ");
        
        $veterinario_id = !empty($_POST['veterinario_id']) ? $_POST['veterinario_id'] : null;
        
        $stmt->execute([
            ':mascota_id' => $_POST['mascota_id'],
            ':usuario_id' => $_SESSION['user_id'],
            ':veterinario_id' => $veterinario_id,
            ':fecha_hora' => $_POST['fecha_hora'],
            ':motivo' => $_POST['motivo'],
            ':tipo_cita' => $_POST['tipo_cita'],
            ':duracion_minutos' => $_POST['duracion_minutos'],
            ':observaciones' => $_POST['observaciones'] ?? null
        ]);
        
        $cita_id = $conn->lastInsertId();
        
        // Crear recordatorio automático si está marcado
        if (isset($_POST['crear_recordatorio']) && $_POST['crear_recordatorio'] == '1') {
            $dias_antelacion = $_POST['recordatorio_dias'] ?? 1;
            $fecha_cita = new DateTime($_POST['fecha_hora']);
            $fecha_recordatorio = clone $fecha_cita;
            $fecha_recordatorio->modify("-{$dias_antelacion} days");
            
            $tipo_cita_texto = [
                'consulta' => 'Consulta General',
                'vacunacion' => 'Vacunación',
                'control' => 'Control de Rutina',
                'emergencia' => 'Emergencia',
                'cirugia' => 'Cirugía',
                'estetica' => 'Estética',
                'otro' => 'Otro'
            ];
            
            $stmt_recordatorio = $conn->prepare("
                INSERT INTO recordatorios (
                    usuario_id, mascota_id, tipo, titulo, descripcion,
                    fecha_recordatorio, prioridad, estado, cita_id,
                    notificar_con_antelacion_dias
                ) VALUES (
                    :usuario_id, :mascota_id, 'cita', :titulo, :descripcion,
                    :fecha_recordatorio, 'media', 'pendiente', :cita_id,
                    :dias_antelacion
                )
            ");
            
            // Obtener nombre de la mascota
            $stmt_mascota = $conn->prepare("SELECT nombre FROM mascotas WHERE id = :id");
            $stmt_mascota->execute([':id' => $_POST['mascota_id']]);
            $mascota = $stmt_mascota->fetch(PDO::FETCH_ASSOC);
            
            $stmt_recordatorio->execute([
                ':usuario_id' => $_SESSION['user_id'],
                ':mascota_id' => $_POST['mascota_id'],
                ':titulo' => '📅 Recordatorio: ' . $tipo_cita_texto[$_POST['tipo_cita']],
                ':descripcion' => "Tienes una cita programada para {$mascota['nombre']} el {$fecha_cita->format('d/m/Y')} a las {$fecha_cita->format('H:i')}.\n\nMotivo: {$_POST['motivo']}",
                ':fecha_recordatorio' => $fecha_recordatorio->format('Y-m-d H:i:s'),
                ':cita_id' => $cita_id,
                ':dias_antelacion' => $dias_antelacion
            ]);
        }
        
        $_SESSION['success'] = "Cita solicitada exitosamente. Recibirás una confirmación pronto.";
        header("Location: mis_citas.php");
        exit();
    }
    
    elseif ($action === 'editar') {
        // Verificar que la cita pertenezca al usuario
        $stmt_check = $conn->prepare("SELECT id, estado FROM citas WHERE id = :id AND usuario_id = :user_id");
        $stmt_check->execute([
            ':id' => $_POST['cita_id'],
            ':user_id' => $_SESSION['user_id']
        ]);
        
        $cita = $stmt_check->fetch();
        
        if (!$cita) {
            $_SESSION['error'] = "No tienes permiso para editar esta cita.";
            header("Location: mis_citas.php");
            exit();
        }
        
        // Solo permitir edición si está pendiente o confirmada
        if (!in_array($cita['estado'], ['pendiente', 'confirmada'])) {
            $_SESSION['error'] = "No puedes editar una cita con estado '{$cita['estado']}'.";
            header("Location: mis_citas.php");
            exit();
        }
        
        // Actualizar cita
        $stmt = $conn->prepare("
            UPDATE citas SET
                fecha_hora = :fecha_hora,
                motivo = :motivo,
                tipo_cita = :tipo_cita,
                duracion_minutos = :duracion_minutos,
                observaciones = :observaciones,
                veterinario_id = :veterinario_id
            WHERE id = :id
        ");
        
        $veterinario_id = !empty($_POST['veterinario_id']) ? $_POST['veterinario_id'] : null;
        
        $stmt->execute([
            ':fecha_hora' => $_POST['fecha_hora'],
            ':motivo' => $_POST['motivo'],
            ':tipo_cita' => $_POST['tipo_cita'],
            ':duracion_minutos' => $_POST['duracion_minutos'],
            ':observaciones' => $_POST['observaciones'] ?? null,
            ':veterinario_id' => $veterinario_id,
            ':id' => $_POST['cita_id']
        ]);
        
        // Actualizar recordatorio asociado si existe
        $stmt_recordatorio = $conn->prepare("
            SELECT id FROM recordatorios WHERE cita_id = :cita_id
        ");
        $stmt_recordatorio->execute([':cita_id' => $_POST['cita_id']]);
        $recordatorio = $stmt_recordatorio->fetch();
        
        if ($recordatorio) {
            $fecha_cita = new DateTime($_POST['fecha_hora']);
            $dias_antelacion = $_POST['recordatorio_dias'] ?? 1;
            $fecha_recordatorio = clone $fecha_cita;
            $fecha_recordatorio->modify("-{$dias_antelacion} days");
            
            $tipo_cita_texto = [
                'consulta' => 'Consulta General',
                'vacunacion' => 'Vacunación',
                'control' => 'Control de Rutina',
                'emergencia' => 'Emergencia',
                'cirugia' => 'Cirugía',
                'estetica' => 'Estética',
                'otro' => 'Otro'
            ];
            
            // Obtener nombre de la mascota
            $stmt_mascota = $conn->prepare("SELECT nombre FROM mascotas WHERE id = (SELECT mascota_id FROM citas WHERE id = :id)");
            $stmt_mascota->execute([':id' => $_POST['cita_id']]);
            $mascota = $stmt_mascota->fetch(PDO::FETCH_ASSOC);
            
            $stmt_update_recordatorio = $conn->prepare("
                UPDATE recordatorios SET
                    titulo = :titulo,
                    descripcion = :descripcion,
                    fecha_recordatorio = :fecha_recordatorio,
                    notificar_con_antelacion_dias = :dias_antelacion,
                    enviado = 0,
                    fecha_envio = NULL
                WHERE id = :id
            ");
            
            $stmt_update_recordatorio->execute([
                ':titulo' => '📅 Recordatorio: ' . $tipo_cita_texto[$_POST['tipo_cita']],
                ':descripcion' => "Tienes una cita programada para {$mascota['nombre']} el {$fecha_cita->format('d/m/Y')} a las {$fecha_cita->format('H:i')}.\n\nMotivo: {$_POST['motivo']}",
                ':fecha_recordatorio' => $fecha_recordatorio->format('Y-m-d H:i:s'),
                ':dias_antelacion' => $dias_antelacion,
                ':id' => $recordatorio['id']
            ]);
        }
        
        $_SESSION['success'] = "Cita actualizada exitosamente.";
        header("Location: mis_citas.php");
        exit();
    }
    
    elseif ($action === 'cancelar') {
        // Verificar que la cita pertenezca al usuario
        $stmt_check = $conn->prepare("SELECT id, estado FROM citas WHERE id = :id AND usuario_id = :user_id");
        $stmt_check->execute([
            ':id' => $_POST['cita_id'],
            ':user_id' => $_SESSION['user_id']
        ]);
        
        $cita = $stmt_check->fetch();
        
        if (!$cita) {
            $_SESSION['error'] = "No tienes permiso para cancelar esta cita.";
            header("Location: mis_citas.php");
            exit();
        }
        
        // Solo permitir cancelación si está pendiente o confirmada
        if (!in_array($cita['estado'], ['pendiente', 'confirmada'])) {
            $_SESSION['error'] = "No puedes cancelar una cita con estado '{$cita['estado']}'.";
            header("Location: mis_citas.php");
            exit();
        }
        
        // Actualizar cita a cancelada
        $stmt = $conn->prepare("
            UPDATE citas SET
                estado = 'cancelada',
                motivo_cancelacion = :motivo_cancelacion
            WHERE id = :id
        ");
        
        $stmt->execute([
            ':motivo_cancelacion' => $_POST['motivo_cancelacion'] ?? 'Cancelada por el usuario',
            ':id' => $_POST['cita_id']
        ]);
        
        // Cancelar recordatorio asociado
        $stmt_recordatorio = $conn->prepare("
            UPDATE recordatorios SET estado = 'cancelado'
            WHERE cita_id = :cita_id
        ");
        $stmt_recordatorio->execute([':cita_id' => $_POST['cita_id']]);
        
        $_SESSION['success'] = "Cita cancelada exitosamente.";
        header("Location: mis_citas.php");
        exit();
    }
    
    elseif ($action === 'cambiar_estado') {
        // Solo veterinarios y admins pueden cambiar estados
        if (!esVeterinario() && !esAdmin()) {
            $_SESSION['error'] = "No tienes permiso para realizar esta acción.";
            header("Location: gestionar_citas.php");
            exit();
        }
        
        $stmt = $conn->prepare("
            UPDATE citas SET estado = :estado WHERE id = :id
        ");
        
        $stmt->execute([
            ':estado' => $_POST['nuevo_estado'],
            ':id' => $_POST['cita_id']
        ]);
        
        $_SESSION['success'] = "Estado de la cita actualizado.";
        header("Location: gestionar_citas.php");
        exit();
    }
    
    elseif ($action === 'asignar_veterinario') {
        // Solo veterinarios y admins
        if (!esVeterinario() && !esAdmin()) {
            $_SESSION['error'] = "No tienes permiso para realizar esta acción.";
            header("Location: gestionar_citas.php");
            exit();
        }
        
        $stmt = $conn->prepare("
            UPDATE citas SET 
                veterinario_id = :veterinario_id,
                consultorio = :consultorio,
                estado = 'confirmada'
            WHERE id = :id
        ");
        
        $stmt->execute([
            ':veterinario_id' => $_POST['veterinario_id'],
            ':consultorio' => $_POST['consultorio'] ?? null,
            ':id' => $_POST['cita_id']
        ]);
        
        $_SESSION['success'] = "Veterinario asignado y cita confirmada.";
        header("Location: gestionar_citas.php");
        exit();
    }
    
    else {
        $_SESSION['error'] = "Acción no válida.";
        header("Location: mis_citas.php");
        exit();
    }
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    header("Location: mis_citas.php");
    exit();
}
?>
