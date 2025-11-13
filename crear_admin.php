<?php
// Script para crear usuario admin
// Ejecutar UNA SOLA VEZ después de instalar la base de datos

$host = "localhost";
$dbname = "misky_vet";
$username = "root";
$password = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Verificar si el usuario admin ya existe
    $check = $conn->prepare("SELECT COUNT(*) FROM usuarios WHERE username = 'admin'");
    $check->execute();
    $exists = $check->fetchColumn();
    
    if ($exists > 0) {
        echo "✅ El usuario 'admin' ya existe en la base de datos.<br><br>";
        echo "📋 Credenciales:<br>";
        echo "Usuario: <strong>admin</strong><br>";
        echo "Contraseña: <strong>admin123</strong><br><br>";
        echo "<a href='login.php'>→ Ir al Login</a>";
    } else {
        // Crear contraseña hasheada
        $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
        
        // Insertar usuario admin
        $stmt = $conn->prepare("INSERT INTO usuarios (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute(['admin', 'admin@misky.vet', $password_hash]);
        
        // Crear usuario demo también
        $password_demo = password_hash('demo123', PASSWORD_DEFAULT);
        $stmt2 = $conn->prepare("INSERT INTO usuarios (username, email, password) VALUES (?, ?, ?)");
        $stmt2->execute(['demo', 'demo@misky.vet', $password_demo]);
        
        echo "✅ ¡Usuarios creados exitosamente!<br><br>";
        echo "📋 Credenciales de Administrador:<br>";
        echo "Usuario: <strong>admin</strong><br>";
        echo "Contraseña: <strong>admin123</strong><br><br>";
        echo "📋 Credenciales de Demo:<br>";
        echo "Usuario: <strong>demo</strong><br>";
        echo "Contraseña: <strong>demo123</strong><br><br>";
        echo "<a href='login.php' style='display: inline-block; padding: 15px 30px; background: #4ec9b0; color: white; text-decoration: none; border-radius: 10px; font-weight: bold;'>→ Ir al Login</a>";
    }
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "<br><br>";
    echo "Asegúrate de que:<br>";
    echo "1. XAMPP esté corriendo (Apache + MySQL)<br>";
    echo "2. Hayas ejecutado el script SQL 'instalar_base.sql' en phpMyAdmin<br>";
    echo "3. La base de datos 'misky_vet' exista<br>";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Admin - MISKY</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .container {
            background: #1e1e1e;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            max-width: 600px;
            text-align: center;
            border: 2px solid #4ec9b0;
        }
        h1 {
            color: #4ec9b0;
            margin-bottom: 20px;
            font-size: 2.5rem;
        }
        a {
            transition: all 0.3s ease;
        }
        a:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(78, 201, 176, 0.4);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🐾 MISKY</h1>
        <?php // El contenido PHP se muestra arriba ?>
    </div>
</body>
</html>
