<?php
session_start();

// Configuración de la base de datos (ajustar según tu configuración)
$host = "localhost";
$dbname = "misky_vet";
$username = "root";
$password = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $user = $_POST['username'];
        $pass = $_POST['password'];
        
        // Preparar consulta para evitar SQL injection
        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE username = :username");
        $stmt->bindParam(':username', $user);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && password_verify($pass, $result['password'])) {
            // Login exitoso
            $_SESSION['user_id'] = $result['id'];
            $_SESSION['username'] = $result['username'];
            $_SESSION['logged_in'] = true;
            
            header("Location: index.php");
            exit();
        } else {
            // Login fallido
            $_SESSION['error'] = "Usuario o contraseña incorrectos";
            header("Location: login.php");
            exit();
        }
    }
} catch(PDOException $e) {
    $_SESSION['error'] = "Error de conexión: " . $e->getMessage();
    header("Location: login.php");
    exit();
}
?>
