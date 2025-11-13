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
        $password_confirmacion = $_POST['password_confirmacion'] ?? '';
        
        if (empty($password_confirmacion)) {
            $_SESSION['error'] = "Debes ingresar tu contraseña para confirmar";
            header("Location: mi_perfil.php");
            exit();
        }
        
        // Verificar contraseña
        $stmt = $conn->prepare("SELECT password FROM usuarios WHERE id = :user_id");
        $stmt->execute([':user_id' => $user_id]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!password_verify($password_confirmacion, $usuario['password'])) {
            $_SESSION['error'] = "Contraseña incorrecta. No se pudo eliminar la cuenta";
            header("Location: mi_perfil.php");
            exit();
        }
        
        // Obtener fotos de mascotas para eliminar archivos físicos
        $stmt = $conn->prepare("SELECT foto FROM mascotas WHERE usuario_id = :user_id AND foto IS NOT NULL");
        $stmt->execute([':user_id' => $user_id]);
        $fotos = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Eliminar archivos de fotos
        foreach ($fotos as $foto) {
            $ruta_foto = __DIR__ . '/' . $foto;
            if (file_exists($ruta_foto)) {
                unlink($ruta_foto);
            }
        }
        
        // Eliminar mascotas del usuario (cascade delete)
        $stmt = $conn->prepare("DELETE FROM mascotas WHERE usuario_id = :user_id");
        $stmt->execute([':user_id' => $user_id]);
        
        // Eliminar consultas IA del usuario
        $stmt = $conn->prepare("DELETE FROM consultas_ia WHERE usuario_id = :user_id");
        $stmt->execute([':user_id' => $user_id]);
        
        // Eliminar usuario
        $stmt = $conn->prepare("DELETE FROM usuarios WHERE id = :user_id");
        $stmt->execute([':user_id' => $user_id]);
        
        // Destruir sesión
        session_destroy();
        
        // Redirigir con mensaje de despedida
        header("Location: login.php?eliminado=1");
        exit();
    } else {
        header("Location: mi_perfil.php");
        exit();
    }
    
} catch(PDOException $e) {
    $_SESSION['error'] = "Error al eliminar la cuenta: " . $e->getMessage();
    header("Location: mi_perfil.php");
    exit();
}
?>
