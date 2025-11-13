<?php
session_start();

// Configuración de la base de datos
$host = "localhost";
$dbname = "misky_vet";
$username = "root";
$password = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $user = $_POST['username'];
        $email = $_POST['email'];
        $pass = $_POST['password'];
        $confirm_pass = $_POST['confirm_password'];
        
        // Validar que las contraseñas coincidan
        if ($pass !== $confirm_pass) {
            $_SESSION['error'] = "Las contraseñas no coinciden";
            header("Location: register.php");
            exit();
        }
        
        // Verificar si el usuario ya existe
        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE username = :username OR email = :email");
        $stmt->bindParam(':username', $user);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['error'] = "El usuario o correo ya existe";
            header("Location: register.php");
            exit();
        }
        
        // Encriptar contraseña
        $hashed_password = password_hash($pass, PASSWORD_DEFAULT);
        
        // Insertar nuevo usuario
        $stmt = $conn->prepare("INSERT INTO usuarios (username, email, password, fecha_registro) VALUES (:username, :email, :password, NOW())");
        $stmt->bindParam(':username', $user);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $hashed_password);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Registro exitoso. Ya puedes iniciar sesión";
            header("Location: login.php");
            exit();
        } else {
            $_SESSION['error'] = "Error al registrar el usuario";
            header("Location: register.php");
            exit();
        }
    }
} catch(PDOException $e) {
    $_SESSION['error'] = "Error de conexión: " . $e->getMessage();
    header("Location: register.php");
    exit();
}
?>
