<?php
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Configuración de la base de datos
$host = "localhost";
$dbname = "misky_vet";
$username = "root";
$password = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $user_id = $_SESSION['user_id'];
        $nuevo_username = trim($_POST['username']);
        $nuevo_email = trim($_POST['email']);
        $password_actual = $_POST['password_actual'] ?? '';
        $password_nueva = $_POST['password_nueva'] ?? '';
        $password_confirmar = $_POST['password_confirmar'] ?? '';
        
        // Validaciones
        if (empty($nuevo_username) || empty($nuevo_email)) {
            $_SESSION['error'] = "El usuario y el email son obligatorios";
            header("Location: editar_perfil.php");
            exit();
        }
        
        if (strlen($nuevo_username) < 3) {
            $_SESSION['error'] = "El nombre de usuario debe tener al menos 3 caracteres";
            header("Location: editar_perfil.php");
            exit();
        }
        
        if (!filter_var($nuevo_email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = "El email no es válido";
            header("Location: editar_perfil.php");
            exit();
        }
        
        // Verificar si el username o email ya existen (excepto el del usuario actual)
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE (username = :username OR email = :email) AND id != :user_id");
        $stmt->execute([
            ':username' => $nuevo_username,
            ':email' => $nuevo_email,
            ':user_id' => $user_id
        ]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['error'] = "El nombre de usuario o email ya están en uso";
            header("Location: editar_perfil.php");
            exit();
        }
        
        // Si se intenta cambiar la contraseña
        $cambiar_password = false;
        if (!empty($password_nueva) || !empty($password_confirmar)) {
            if (empty($password_actual)) {
                $_SESSION['error'] = "Debes ingresar tu contraseña actual para cambiarla";
                header("Location: editar_perfil.php");
                exit();
            }
            
            if ($password_nueva !== $password_confirmar) {
                $_SESSION['error'] = "Las contraseñas nuevas no coinciden";
                header("Location: editar_perfil.php");
                exit();
            }
            
            if (strlen($password_nueva) < 6) {
                $_SESSION['error'] = "La nueva contraseña debe tener al menos 6 caracteres";
                header("Location: editar_perfil.php");
                exit();
            }
            
            // Verificar contraseña actual
            $stmt = $conn->prepare("SELECT password FROM usuarios WHERE id = :user_id");
            $stmt->execute([':user_id' => $user_id]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!password_verify($password_actual, $usuario['password'])) {
                $_SESSION['error'] = "La contraseña actual es incorrecta";
                header("Location: editar_perfil.php");
                exit();
            }
            
            $cambiar_password = true;
        }
        
        // Actualizar datos
        if ($cambiar_password) {
            $password_hash = password_hash($password_nueva, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE usuarios SET username = :username, email = :email, password = :password WHERE id = :user_id");
            $stmt->execute([
                ':username' => $nuevo_username,
                ':email' => $nuevo_email,
                ':password' => $password_hash,
                ':user_id' => $user_id
            ]);
        } else {
            $stmt = $conn->prepare("UPDATE usuarios SET username = :username, email = :email WHERE id = :user_id");
            $stmt->execute([
                ':username' => $nuevo_username,
                ':email' => $nuevo_email,
                ':user_id' => $user_id
            ]);
        }
        
        // Actualizar sesión
        $_SESSION['username'] = $nuevo_username;
        
        $_SESSION['success'] = "✅ Perfil actualizado exitosamente" . ($cambiar_password ? " (contraseña incluida)" : "");
        header("Location: mi_perfil.php");
        exit();
    }
    
} catch(PDOException $e) {
    $_SESSION['error'] = "Error al actualizar el perfil: " . $e->getMessage();
    header("Location: editar_perfil.php");
    exit();
}
?>
