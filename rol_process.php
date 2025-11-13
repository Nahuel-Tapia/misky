<?php
session_start();
require_once 'includes/permisos.php';

// Verificar autenticación y permisos
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

requiereRol('admin', 'index.php');

// Conexión a la base de datos
$conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';
    
    try {
        switch($action) {
            case 'create':
                // Crear nuevo rol
                $nombre = strtolower(trim($_POST['nombre']));
                $nombre_display = trim($_POST['nombre_display']);
                $descripcion = trim($_POST['descripcion'] ?? '');
                $color = $_POST['color'] ?? '#4ec9b0';
                $icono = $_POST['icono'] ?? '👤';
                $permisos = $_POST['permisos'] ?? [];
                
                // Validar que el nombre no exista
                $stmt_check = $conn->prepare("SELECT id FROM roles WHERE nombre = :nombre");
                $stmt_check->execute([':nombre' => $nombre]);
                if ($stmt_check->rowCount() > 0) {
                    $_SESSION['error'] = "Ya existe un rol con ese identificador";
                    header("Location: gestionar_rol.php");
                    exit();
                }
                
                // Validar nombre (solo letras minúsculas y guiones bajos)
                if (!preg_match('/^[a-z_]+$/', $nombre)) {
                    $_SESSION['error'] = "El identificador solo puede contener letras minúsculas y guiones bajos";
                    header("Location: gestionar_rol.php");
                    exit();
                }
                
                // Convertir permisos a JSON
                $permisos_json = json_encode($permisos);
                
                // Insertar nuevo rol
                $stmt = $conn->prepare("
                    INSERT INTO roles (nombre, nombre_display, descripcion, permisos, color, icono, es_sistema)
                    VALUES (:nombre, :nombre_display, :descripcion, :permisos, :color, :icono, FALSE)
                ");
                $stmt->execute([
                    ':nombre' => $nombre,
                    ':nombre_display' => $nombre_display,
                    ':descripcion' => $descripcion,
                    ':permisos' => $permisos_json,
                    ':color' => $color,
                    ':icono' => $icono
                ]);
                
                $_SESSION['success'] = "✅ Rol creado exitosamente";
                header("Location: roles.php");
                exit();
                break;
                
            case 'update':
                // Actualizar rol existente
                $rol_id = $_POST['rol_id'];
                $nombre_display = trim($_POST['nombre_display']);
                $descripcion = trim($_POST['descripcion'] ?? '');
                $color = $_POST['color'] ?? '#4ec9b0';
                $icono = $_POST['icono'] ?? '👤';
                $permisos = $_POST['permisos'] ?? [];
                
                // Verificar si existe el rol
                $stmt_check = $conn->prepare("SELECT es_sistema, nombre FROM roles WHERE id = :id");
                $stmt_check->execute([':id' => $rol_id]);
                $rol_actual = $stmt_check->fetch(PDO::FETCH_ASSOC);
                
                if (!$rol_actual) {
                    $_SESSION['error'] = "Rol no encontrado";
                    header("Location: roles.php");
                    exit();
                }
                
                // Convertir permisos a JSON
                $permisos_json = json_encode($permisos);
                
                // Si es rol del sistema, no se puede cambiar el nombre interno
                if ($rol_actual['es_sistema']) {
                    $stmt = $conn->prepare("
                        UPDATE roles 
                        SET nombre_display = :nombre_display,
                            descripcion = :descripcion,
                            permisos = :permisos,
                            color = :color,
                            icono = :icono
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        ':nombre_display' => $nombre_display,
                        ':descripcion' => $descripcion,
                        ':permisos' => $permisos_json,
                        ':color' => $color,
                        ':icono' => $icono,
                        ':id' => $rol_id
                    ]);
                } else {
                    // Roles personalizados pueden cambiar el nombre
                    $nombre = strtolower(trim($_POST['nombre']));
                    
                    // Validar nombre
                    if (!preg_match('/^[a-z_]+$/', $nombre)) {
                        $_SESSION['error'] = "El identificador solo puede contener letras minúsculas y guiones bajos";
                        header("Location: gestionar_rol.php?id=" . $rol_id);
                        exit();
                    }
                    
                    // Verificar que el nombre no esté en uso por otro rol
                    if ($nombre !== $rol_actual['nombre']) {
                        $stmt_check2 = $conn->prepare("SELECT id FROM roles WHERE nombre = :nombre AND id != :id");
                        $stmt_check2->execute([':nombre' => $nombre, ':id' => $rol_id]);
                        if ($stmt_check2->rowCount() > 0) {
                            $_SESSION['error'] = "Ya existe un rol con ese identificador";
                            header("Location: gestionar_rol.php?id=" . $rol_id);
                            exit();
                        }
                    }
                    
                    $stmt = $conn->prepare("
                        UPDATE roles 
                        SET nombre = :nombre,
                            nombre_display = :nombre_display,
                            descripcion = :descripcion,
                            permisos = :permisos,
                            color = :color,
                            icono = :icono
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        ':nombre' => $nombre,
                        ':nombre_display' => $nombre_display,
                        ':descripcion' => $descripcion,
                        ':permisos' => $permisos_json,
                        ':color' => $color,
                        ':icono' => $icono,
                        ':id' => $rol_id
                    ]);
                }
                
                $_SESSION['success'] = "✅ Rol actualizado exitosamente";
                header("Location: roles.php");
                exit();
                break;
                
            case 'delete':
                // Eliminar rol
                $rol_id = $_POST['rol_id'];
                
                // Verificar que no sea un rol del sistema
                $stmt_check = $conn->prepare("SELECT es_sistema, nombre FROM roles WHERE id = :id");
                $stmt_check->execute([':id' => $rol_id]);
                $rol = $stmt_check->fetch(PDO::FETCH_ASSOC);
                
                if (!$rol) {
                    $_SESSION['error'] = "Rol no encontrado";
                    header("Location: roles.php");
                    exit();
                }
                
                if ($rol['es_sistema']) {
                    $_SESSION['error'] = "Los roles del sistema no se pueden eliminar";
                    header("Location: roles.php");
                    exit();
                }
                
                // Obtener ID del rol "usuario" por defecto
                $stmt_default = $conn->prepare("SELECT id FROM roles WHERE nombre = 'usuario'");
                $stmt_default->execute();
                $rol_usuario_id = $stmt_default->fetchColumn();
                
                // Reasignar usuarios que tengan este rol al rol "usuario"
                $stmt_reasignar = $conn->prepare("UPDATE usuarios SET rol_id = :nuevo_rol WHERE rol_id = :rol_id");
                $stmt_reasignar->execute([
                    ':nuevo_rol' => $rol_usuario_id,
                    ':rol_id' => $rol_id
                ]);
                
                // Eliminar el rol
                $stmt_delete = $conn->prepare("DELETE FROM roles WHERE id = :id");
                $stmt_delete->execute([':id' => $rol_id]);
                
                $_SESSION['success'] = "✅ Rol eliminado exitosamente";
                header("Location: roles.php");
                exit();
                break;
                
            case 'asignar':
                // Asignar rol a usuario
                $usuario_id = $_POST['usuario_id'];
                $rol_id = $_POST['rol_id'];
                
                // Obtener rol anterior
                $stmt_anterior = $conn->prepare("SELECT rol_id FROM usuarios WHERE id = :id");
                $stmt_anterior->execute([':id' => $usuario_id]);
                $rol_anterior_id = $stmt_anterior->fetchColumn();
                
                // Actualizar rol del usuario
                $stmt = $conn->prepare("UPDATE usuarios SET rol_id = :rol_id WHERE id = :id");
                $stmt->execute([
                    ':rol_id' => $rol_id,
                    ':id' => $usuario_id
                ]);
                
                // Registrar en auditoría
                registrarCambioRol($usuario_id, $rol_anterior_id, $rol_id, 'Cambio manual desde panel de administración');
                
                $_SESSION['success'] = "✅ Rol asignado exitosamente";
                header("Location: " . ($_POST['redirect'] ?? 'roles.php'));
                exit();
                break;
                
            default:
                $_SESSION['error'] = "Acción no válida";
                header("Location: roles.php");
                exit();
        }
        
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error al procesar la operación: " . $e->getMessage();
        header("Location: roles.php");
        exit();
    }
} else {
    header("Location: roles.php");
    exit();
}
?>
