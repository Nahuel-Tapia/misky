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
    
    if ($action === 'marcar_visto') {
        // Verificar que el recordatorio pertenezca al usuario
        $stmt_check = $conn->prepare("SELECT id FROM recordatorios WHERE id = :id AND usuario_id = :user_id");
        $stmt_check->execute([
            ':id' => $_POST['recordatorio_id'],
            ':user_id' => $_SESSION['user_id']
        ]);
        
        if (!$stmt_check->fetch()) {
            $_SESSION['error'] = "No tienes permiso para modificar este recordatorio.";
            header("Location: recordatorios.php");
            exit();
        }
        
        // Marcar como visto
        $stmt = $conn->prepare("
            UPDATE recordatorios SET 
                estado = 'visto',
                visto = 1,
                fecha_visto = NOW()
            WHERE id = :id
        ");
        
        $stmt->execute([':id' => $_POST['recordatorio_id']]);
        
        $_SESSION['success'] = "Recordatorio marcado como visto.";
        header("Location: recordatorios.php");
        exit();
    }
    
    elseif ($action === 'completar') {
        // Verificar que el recordatorio pertenezca al usuario
        $stmt_check = $conn->prepare("SELECT id FROM recordatorios WHERE id = :id AND usuario_id = :user_id");
        $stmt_check->execute([
            ':id' => $_POST['recordatorio_id'],
            ':user_id' => $_SESSION['user_id']
        ]);
        
        if (!$stmt_check->fetch()) {
            $_SESSION['error'] = "No tienes permiso para modificar este recordatorio.";
            header("Location: recordatorios.php");
            exit();
        }
        
        // Marcar como completado
        $stmt = $conn->prepare("
            UPDATE recordatorios SET 
                estado = 'completado',
                visto = 1,
                fecha_visto = NOW()
            WHERE id = :id
        ");
        
        $stmt->execute([':id' => $_POST['recordatorio_id']]);
        
        $_SESSION['success'] = "Recordatorio completado.";
        header("Location: recordatorios.php");
        exit();
    }
    
    elseif ($action === 'crear') {
        // Solo veterinarios y admins pueden crear recordatorios manualmente
        if (!esVeterinario() && !esAdmin()) {
            $_SESSION['error'] = "No tienes permiso para crear recordatorios.";
            header("Location: recordatorios.php");
            exit();
        }
        
        $stmt = $conn->prepare("
            INSERT INTO recordatorios (
                usuario_id, mascota_id, tipo, titulo, descripcion,
                fecha_recordatorio, repetir, prioridad, estado,
                cita_id, consulta_id, notificar_con_antelacion_dias, notas
            ) VALUES (
                :usuario_id, :mascota_id, :tipo, :titulo, :descripcion,
                :fecha_recordatorio, :repetir, :prioridad, 'pendiente',
                :cita_id, :consulta_id, :notificar_dias, :notas
            )
        ");
        
        $stmt->execute([
            ':usuario_id' => $_POST['usuario_id'],
            ':mascota_id' => !empty($_POST['mascota_id']) ? $_POST['mascota_id'] : null,
            ':tipo' => $_POST['tipo'],
            ':titulo' => $_POST['titulo'],
            ':descripcion' => $_POST['descripcion'],
            ':fecha_recordatorio' => $_POST['fecha_recordatorio'],
            ':repetir' => $_POST['repetir'],
            ':prioridad' => $_POST['prioridad'],
            ':cita_id' => !empty($_POST['cita_id']) ? $_POST['cita_id'] : null,
            ':consulta_id' => !empty($_POST['consulta_id']) ? $_POST['consulta_id'] : null,
            ':notificar_dias' => $_POST['notificar_dias'] ?? 0,
            ':notas' => $_POST['notas'] ?? null
        ]);
        
        $_SESSION['success'] = "Recordatorio creado exitosamente.";
        header("Location: gestionar_recordatorio.php");
        exit();
    }
    
    elseif ($action === 'editar') {
        // Solo veterinarios y admins pueden editar recordatorios
        if (!esVeterinario() && !esAdmin()) {
            $_SESSION['error'] = "No tienes permiso para editar recordatorios.";
            header("Location: recordatorios.php");
            exit();
        }
        
        $stmt = $conn->prepare("
            UPDATE recordatorios SET
                tipo = :tipo,
                titulo = :titulo,
                descripcion = :descripcion,
                fecha_recordatorio = :fecha_recordatorio,
                repetir = :repetir,
                prioridad = :prioridad,
                notificar_con_antelacion_dias = :notificar_dias,
                notas = :notas
            WHERE id = :id
        ");
        
        $stmt->execute([
            ':tipo' => $_POST['tipo'],
            ':titulo' => $_POST['titulo'],
            ':descripcion' => $_POST['descripcion'],
            ':fecha_recordatorio' => $_POST['fecha_recordatorio'],
            ':repetir' => $_POST['repetir'],
            ':prioridad' => $_POST['prioridad'],
            ':notificar_dias' => $_POST['notificar_dias'] ?? 0,
            ':notas' => $_POST['notas'] ?? null,
            ':id' => $_POST['recordatorio_id']
        ]);
        
        $_SESSION['success'] = "Recordatorio actualizado exitosamente.";
        header("Location: gestionar_recordatorio.php");
        exit();
    }
    
    elseif ($action === 'eliminar') {
        // Solo veterinarios y admins pueden eliminar recordatorios
        if (!esVeterinario() && !esAdmin()) {
            $_SESSION['error'] = "No tienes permiso para eliminar recordatorios.";
            header("Location: recordatorios.php");
            exit();
        }
        
        $stmt = $conn->prepare("DELETE FROM recordatorios WHERE id = :id");
        $stmt->execute([':id' => $_POST['recordatorio_id']]);
        
        $_SESSION['success'] = "Recordatorio eliminado exitosamente.";
        header("Location: gestionar_recordatorio.php");
        exit();
    }
    
    else {
        $_SESSION['error'] = "Acción no válida.";
        header("Location: recordatorios.php");
        exit();
    }
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    header("Location: recordatorios.php");
    exit();
}
?>
