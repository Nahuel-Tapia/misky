<?php
// SCRIPT DE DIAGNÓSTICO - MISKY
// Verifica el estado de la base de datos y usuarios

$host = "localhost";
$dbname = "misky_vet";
$username = "root";
$password = "";

echo "<h1>🔍 Diagnóstico MISKY</h1>";
echo "<style>
    body { font-family: Arial; padding: 20px; background: #1a1a1a; color: white; }
    .success { color: #4ec9b0; font-weight: bold; }
    .error { color: #ff6b6b; font-weight: bold; }
    .info { background: #2d2d2d; padding: 15px; margin: 10px 0; border-radius: 10px; }
    h2 { color: #4ec9b0; }
</style>";

try {
    // 1. Verificar conexión a MySQL
    echo "<div class='info'>";
    echo "<h2>1️⃣ Conexión a MySQL</h2>";
    $conn = new PDO("mysql:host=$host", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<span class='success'>✅ Conexión exitosa a MySQL</span>";
    echo "</div>";
    
    // 2. Verificar si existe la base de datos
    echo "<div class='info'>";
    echo "<h2>2️⃣ Base de Datos</h2>";
    $stmt = $conn->query("SHOW DATABASES LIKE 'misky_vet'");
    $db_exists = $stmt->rowCount() > 0;
    
    if ($db_exists) {
        echo "<span class='success'>✅ Base de datos 'misky_vet' existe</span>";
        
        // Conectar a la base de datos
        $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // 3. Verificar tablas
        echo "<br><br><h2>3️⃣ Tablas</h2>";
        $tables = $conn->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        
        if (in_array('usuarios', $tables)) {
            echo "<span class='success'>✅ Tabla 'usuarios' existe</span><br>";
        } else {
            echo "<span class='error'>❌ Tabla 'usuarios' NO existe</span><br>";
        }
        
        if (in_array('mascotas', $tables)) {
            echo "<span class='success'>✅ Tabla 'mascotas' existe</span><br>";
        } else {
            echo "<span class='error'>❌ Tabla 'mascotas' NO existe</span><br>";
        }
        
        // 4. Verificar usuarios
        if (in_array('usuarios', $tables)) {
            echo "<br><h2>4️⃣ Usuarios Registrados</h2>";
            $usuarios = $conn->query("SELECT id, username, email, fecha_registro FROM usuarios")->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($usuarios) > 0) {
                echo "<span class='success'>✅ Se encontraron " . count($usuarios) . " usuario(s):</span><br><br>";
                echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
                echo "<tr style='background: #4ec9b0; color: #1a1a1a;'><th>ID</th><th>Usuario</th><th>Email</th><th>Fecha Registro</th></tr>";
                foreach ($usuarios as $u) {
                    echo "<tr>";
                    echo "<td>" . $u['id'] . "</td>";
                    echo "<td><strong>" . $u['username'] . "</strong></td>";
                    echo "<td>" . $u['email'] . "</td>";
                    echo "<td>" . $u['fecha_registro'] . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
                
                // Verificar el hash del admin
                echo "<br><h2>5️⃣ Verificación de Contraseñas</h2>";
                $admin = $conn->query("SELECT password FROM usuarios WHERE username = 'admin'")->fetch(PDO::FETCH_ASSOC);
                if ($admin) {
                    $test_password = 'admin123';
                    $is_valid = password_verify($test_password, $admin['password']);
                    
                    if ($is_valid) {
                        echo "<span class='success'>✅ La contraseña 'admin123' es CORRECTA para el usuario 'admin'</span>";
                    } else {
                        echo "<span class='error'>❌ La contraseña 'admin123' NO coincide con el hash almacenado</span><br>";
                        echo "<span class='error'>🔧 Necesitas recrear el usuario admin</span>";
                    }
                    
                    echo "<br><br>Hash almacenado: <code style='background: #000; padding: 5px; border-radius: 5px;'>" . htmlspecialchars($admin['password']) . "</code>";
                }
                
            } else {
                echo "<span class='error'>❌ NO hay usuarios registrados</span><br>";
                echo "<span class='info'>🔧 Debes crear usuarios usando crear_admin.php</span>";
            }
        }
        
    } else {
        echo "<span class='error'>❌ Base de datos 'misky_vet' NO existe</span><br>";
        echo "<span class='info'>🔧 Ejecuta el script SQL 'instalar_base.sql' en phpMyAdmin</span>";
    }
    echo "</div>";
    
} catch(PDOException $e) {
    echo "<div class='info'>";
    echo "<span class='error'>❌ Error: " . $e->getMessage() . "</span>";
    echo "</div>";
}

echo "<br><hr><br>";
echo "<h2>📋 Soluciones Rápidas</h2>";
echo "<div class='info'>";
echo "<strong>Si el diagnóstico muestra errores:</strong><br><br>";
echo "1. <a href='http://localhost/phpmyadmin' style='color: #4ec9b0;'>Ir a phpMyAdmin</a> → Ejecutar instalar_base.sql<br>";
echo "2. <a href='crear_admin.php' style='color: #4ec9b0;'>Crear usuario admin</a><br>";
echo "3. <a href='login.php' style='color: #4ec9b0;'>Ir al Login</a><br>";
echo "</div>";
?>
