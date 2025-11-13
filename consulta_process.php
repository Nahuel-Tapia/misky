<?php
session_start();
require_once 'includes/permisos.php';

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Verificar si el usuario es médico o admin usando el sistema de roles
if (!esVeterinario() && !esAdmin()) {
    $_SESSION['error'] = "No tienes permisos para realizar esta acción";
    header("Location: historial.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $action = $_POST['action'] ?? 'crear';
        
        // ELIMINAR CONSULTA
        if ($action == 'eliminar') {
            $consulta_id = $_POST['id'];
            
            // Eliminar la consulta
            $stmt = $conn->prepare("DELETE FROM consultas_ia WHERE id = :id");
            $stmt->execute([':id' => $consulta_id]);
            
            $_SESSION['success'] = "✅ Consulta eliminada correctamente";
            header("Location: consultas_medicas.php");
            exit();
        }
        
        // Modo edición o creación
        $edit_mode = isset($_POST['consulta_id']) && !empty($_POST['consulta_id']);
        
        // Validar campos requeridos
        $required_fields = ['usuario_id', 'mascota_id', 'sintomas', 'diagnostico_medico', 'tratamiento', 'prioridad', 'estado'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $_SESSION['error'] = "Todos los campos obligatorios deben ser completados";
                header("Location: gestionar_consulta.php" . ($edit_mode ? "?id=" . $_POST['consulta_id'] : ""));
                exit();
            }
        }
        
        // Preparar datos
        $usuario_id = $_POST['usuario_id'];
        $mascota_id = $_POST['mascota_id'];
        $sintomas = trim($_POST['sintomas']);
        $diagnostico_ia = trim($_POST['diagnostico_ia'] ?? '');
        $diagnostico_medico = trim($_POST['diagnostico_medico']);
        $tratamiento = trim($_POST['tratamiento']);
        $medicamentos = trim($_POST['medicamentos'] ?? '');
        $recomendaciones = trim($_POST['recomendaciones'] ?? '');
        $proximo_control = !empty($_POST['proximo_control']) ? $_POST['proximo_control'] : null;
        $prioridad = $_POST['prioridad'];
        $estado = $_POST['estado'];
        $notas_medicas = trim($_POST['notas_medicas'] ?? '');
        
        // Verificar que la mascota pertenece al usuario
        $stmt_verify = $conn->prepare("SELECT id FROM mascotas WHERE id = :mascota_id AND usuario_id = :usuario_id");
        $stmt_verify->execute([
            ':mascota_id' => $mascota_id,
            ':usuario_id' => $usuario_id
        ]);
        
        if ($stmt_verify->rowCount() == 0) {
            $_SESSION['error'] = "La mascota seleccionada no pertenece al propietario";
            header("Location: gestionar_consulta.php" . ($edit_mode ? "?id=" . $_POST['consulta_id'] : ""));
            exit();
        }
        
        if ($edit_mode) {
            // Actualizar consulta existente
            $sql = "UPDATE consultas_ia SET 
                    mascota_id = :mascota_id,
                    sintomas = :sintomas,
                    diagnostico_ia = :diagnostico_ia,
                    diagnostico_medico = :diagnostico_medico,
                    tratamiento = :tratamiento,
                    medicamentos = :medicamentos,
                    recomendaciones = :recomendaciones,
                    proximo_control = :proximo_control,
                    estado = :estado,
                    prioridad = :prioridad,
                    notas_medicas = :notas_medicas,
                    modificado_por = :modificado_por,
                    fecha_modificacion = NOW()
                    WHERE id = :consulta_id";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':mascota_id' => $mascota_id,
                ':sintomas' => $sintomas,
                ':diagnostico_ia' => $diagnostico_ia,
                ':diagnostico_medico' => $diagnostico_medico,
                ':tratamiento' => $tratamiento,
                ':medicamentos' => $medicamentos,
                ':recomendaciones' => $recomendaciones,
                ':proximo_control' => $proximo_control,
                ':estado' => $estado,
                ':prioridad' => $prioridad,
                ':notas_medicas' => $notas_medicas,
                ':modificado_por' => $_SESSION['user_id'],
                ':consulta_id' => $_POST['consulta_id']
            ]);
            
            $_SESSION['success'] = "✅ Consulta actualizada exitosamente";
        } else {
            // Crear nueva consulta
            $sql = "INSERT INTO consultas_ia (
                    usuario_id, mascota_id, sintomas, diagnostico_ia, 
                    diagnostico_medico, tratamiento, medicamentos, 
                    recomendaciones, proximo_control, estado, prioridad, 
                    notas_medicas, creado_por, modificado_por
                    ) VALUES (
                    :usuario_id, :mascota_id, :sintomas, :diagnostico_ia,
                    :diagnostico_medico, :tratamiento, :medicamentos,
                    :recomendaciones, :proximo_control, :estado, :prioridad,
                    :notas_medicas, :creado_por, :modificado_por
                    )";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':usuario_id' => $usuario_id,
                ':mascota_id' => $mascota_id,
                ':sintomas' => $sintomas,
                ':diagnostico_ia' => $diagnostico_ia,
                ':diagnostico_medico' => $diagnostico_medico,
                ':tratamiento' => $tratamiento,
                ':medicamentos' => $medicamentos,
                ':recomendaciones' => $recomendaciones,
                ':proximo_control' => $proximo_control,
                ':estado' => $estado,
                ':prioridad' => $prioridad,
                ':notas_medicas' => $notas_medicas,
                ':creado_por' => $_SESSION['user_id'],
                ':modificado_por' => $_SESSION['user_id']
            ]);
            
            $consulta_id = $conn->lastInsertId();
            
            // Si viene desde una cita, actualizar la cita
            if (isset($_POST['cita_id']) && !empty($_POST['cita_id'])) {
                $stmt_update_cita = $conn->prepare("
                    UPDATE citas SET 
                        consulta_id = :consulta_id,
                        consulta_creada = 1,
                        estado = 'completada'
                    WHERE id = :cita_id
                ");
                $stmt_update_cita->execute([
                    ':consulta_id' => $consulta_id,
                    ':cita_id' => $_POST['cita_id']
                ]);
            }
            
            $_SESSION['success'] = "✅ Consulta creada exitosamente";
        }
        
        header("Location: consultas_medicas.php");
        exit();
        
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error al procesar la consulta: " . $e->getMessage();
        header("Location: gestionar_consulta.php" . ($edit_mode ? "?id=" . $_POST['consulta_id'] : ""));
        exit();
    }
} else {
    header("Location: consultas_medicas.php");
    exit();
}
?>
