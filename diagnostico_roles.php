<?php
// Diagnóstico del sistema de roles - MISKY
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnóstico de Roles - MISKY</title>
    <style>
        body {
            font-family: 'Courier New', monospace;
            background: #1a1a1a;
            color: #4ec9b0;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #2d2d2d;
            padding: 30px;
            border-radius: 10px;
        }
        h1 { color: #4ec9b0; border-bottom: 2px solid #4ec9b0; padding-bottom: 10px; }
        h2 { color: #ffd93d; margin-top: 30px; }
        .success { color: #51cf66; }
        .error { color: #ff6b6b; }
        .warning { color: #ffd93d; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: #1a1a1a;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border: 1px solid #444;
        }
        th {
            background: #4ec9b0;
            color: #1a1a1a;
            font-weight: bold;
        }
        .info-box {
            background: #1a1a1a;
            padding: 15px;
            border-left: 4px solid #4ec9b0;
            margin: 15px 0;
        }
        pre {
            background: #1a1a1a;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Diagnóstico del Sistema de Roles - MISKY</h1>
        
        <?php
        try {
            $conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            echo "<div class='info-box success'>✅ Conexión a la base de datos exitosa</div>";
            
            // 1. Verificar si existe la tabla roles
            echo "<h2>1. Verificar Tabla de Roles</h2>";
            $stmt = $conn->query("SHOW TABLES LIKE 'roles'");
            if ($stmt->rowCount() > 0) {
                echo "<div class='info-box success'>✅ La tabla 'roles' existe</div>";
                
                // Mostrar estructura
                $stmt_structure = $conn->query("DESCRIBE roles");
                echo "<table><tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th></tr>";
                while ($row = $stmt_structure->fetch(PDO::FETCH_ASSOC)) {
                    echo "<tr>";
                    echo "<td>{$row['Field']}</td>";
                    echo "<td>{$row['Type']}</td>";
                    echo "<td>{$row['Null']}</td>";
                    echo "<td>{$row['Key']}</td>";
                    echo "<td>{$row['Default']}</td>";
                    echo "</tr>";
                }
                echo "</table>";
            } else {
                echo "<div class='info-box error'>❌ La tabla 'roles' NO existe. Debes ejecutar setup_roles.sql</div>";
            }
            
            // 2. Verificar roles del sistema
            echo "<h2>2. Roles del Sistema</h2>";
            $stmt_roles = $conn->query("SELECT * FROM roles ORDER BY es_sistema DESC, nombre");
            if ($stmt_roles->rowCount() > 0) {
                echo "<table><tr><th>ID</th><th>Nombre</th><th>Display</th><th>Color</th><th>Icono</th><th>Sistema</th><th>Activo</th></tr>";
                while ($rol = $stmt_roles->fetch(PDO::FETCH_ASSOC)) {
                    $sistema = $rol['es_sistema'] ? '🔒 SÍ' : '📝 NO';
                    $activo = $rol['activo'] ? '✅' : '❌';
                    echo "<tr>";
                    echo "<td>{$rol['id']}</td>";
                    echo "<td><strong>{$rol['nombre']}</strong></td>";
                    echo "<td>{$rol['nombre_display']}</td>";
                    echo "<td style='color: {$rol['color']}'>{$rol['color']}</td>";
                    echo "<td style='font-size: 1.5em'>{$rol['icono']}</td>";
                    echo "<td>{$sistema}</td>";
                    echo "<td>{$activo}</td>";
                    echo "</tr>";
                }
                echo "</table>";
            } else {
                echo "<div class='info-box error'>❌ No hay roles creados. Ejecuta setup_roles.sql</div>";
            }
            
            // 3. Verificar si usuarios tiene columna rol_id
            echo "<h2>3. Verificar Estructura de Usuarios</h2>";
            $stmt_users_structure = $conn->query("DESCRIBE usuarios");
            $tiene_rol_id = false;
            $tiene_rol_old = false;
            
            echo "<table><tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th></tr>";
            while ($row = $stmt_users_structure->fetch(PDO::FETCH_ASSOC)) {
                if ($row['Field'] == 'rol_id') $tiene_rol_id = true;
                if ($row['Field'] == 'rol') $tiene_rol_old = true;
                
                $highlight = ($row['Field'] == 'rol_id' || $row['Field'] == 'rol') ? 'style="background: #4ec9b0; color: #1a1a1a;"' : '';
                echo "<tr {$highlight}>";
                echo "<td>{$row['Field']}</td>";
                echo "<td>{$row['Type']}</td>";
                echo "<td>{$row['Null']}</td>";
                echo "<td>{$row['Key']}</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            if ($tiene_rol_id) {
                echo "<div class='info-box success'>✅ La columna 'rol_id' existe (nuevo sistema)</div>";
            } else {
                echo "<div class='info-box error'>❌ La columna 'rol_id' NO existe. Ejecuta setup_roles.sql</div>";
            }
            
            if ($tiene_rol_old) {
                echo "<div class='info-box warning'>⚠️ La columna 'rol' antigua aún existe. Debería eliminarse al ejecutar setup_roles.sql</div>";
            }
            
            // 4. Verificar usuario admin
            echo "<h2>4. Usuario Admin</h2>";
            $stmt_admin = $conn->query("
                SELECT u.*, r.nombre as rol_nombre, r.nombre_display, r.color, r.icono 
                FROM usuarios u 
                LEFT JOIN roles r ON u.rol_id = r.id 
                WHERE u.username = 'admin'
            ");
            
            if ($stmt_admin->rowCount() > 0) {
                $admin = $stmt_admin->fetch(PDO::FETCH_ASSOC);
                echo "<div class='info-box success'>✅ Usuario 'admin' encontrado</div>";
                echo "<table>";
                echo "<tr><th>Campo</th><th>Valor</th></tr>";
                echo "<tr><td>ID</td><td>{$admin['id']}</td></tr>";
                echo "<tr><td>Username</td><td><strong>{$admin['username']}</strong></td></tr>";
                echo "<tr><td>Email</td><td>{$admin['email']}</td></tr>";
                echo "<tr><td>Rol ID</td><td>{$admin['rol_id']}</td></tr>";
                
                if ($admin['rol_nombre']) {
                    echo "<tr style='background: {$admin['color']}; color: #1a1a1a;'>";
                    echo "<td><strong>Rol Asignado</strong></td>";
                    echo "<td><strong>{$admin['icono']} {$admin['nombre_display']} ({$admin['rol_nombre']})</strong></td>";
                    echo "</tr>";
                    
                    if ($admin['rol_nombre'] === 'admin') {
                        echo "<tr><td colspan='2' style='background: #51cf66; color: #1a1a1a; text-align: center;'>";
                        echo "<strong>✅ EL USUARIO ADMIN TIENE EL ROL DE ADMINISTRADOR</strong>";
                        echo "</td></tr>";
                    } else {
                        echo "<tr><td colspan='2' style='background: #ff6b6b; color: white; text-align: center;'>";
                        echo "<strong>❌ EL USUARIO ADMIN NO TIENE EL ROL DE ADMINISTRADOR</strong>";
                        echo "</td></tr>";
                    }
                } else {
                    echo "<tr style='background: #ff6b6b; color: white;'>";
                    echo "<td><strong>Rol Asignado</strong></td>";
                    echo "<td><strong>❌ SIN ROL ASIGNADO</strong></td>";
                    echo "</tr>";
                }
                
                echo "<tr><td>Activo</td><td>" . ($admin['activo'] ? '✅ Sí' : '❌ No') . "</td></tr>";
                echo "<tr><td>Fecha Registro</td><td>{$admin['fecha_registro']}</td></tr>";
                echo "</table>";
            } else {
                echo "<div class='info-box error'>❌ Usuario 'admin' NO encontrado en la base de datos</div>";
            }
            
            // 5. Todos los usuarios con roles
            echo "<h2>5. Todos los Usuarios y sus Roles</h2>";
            $stmt_all = $conn->query("
                SELECT u.id, u.username, u.email, u.activo, r.nombre_display, r.nombre as rol_nombre, r.color, r.icono
                FROM usuarios u
                LEFT JOIN roles r ON u.rol_id = r.id
                ORDER BY u.id
            ");
            
            echo "<table>";
            echo "<tr><th>ID</th><th>Usuario</th><th>Email</th><th>Rol</th><th>Activo</th></tr>";
            while ($user = $stmt_all->fetch(PDO::FETCH_ASSOC)) {
                $color = $user['color'] ?? '#888';
                $icono = $user['icono'] ?? '❓';
                $rol_display = $user['nombre_display'] ?? '⚠️ Sin rol';
                $activo = $user['activo'] ? '✅' : '❌';
                
                echo "<tr>";
                echo "<td>{$user['id']}</td>";
                echo "<td><strong>{$user['username']}</strong></td>";
                echo "<td>{$user['email']}</td>";
                echo "<td style='color: {$color}'>{$icono} {$rol_display}</td>";
                echo "<td>{$activo}</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // 6. Script de corrección
            echo "<h2>6. Script de Corrección (si es necesario)</h2>";
            echo "<div class='info-box warning'>";
            echo "<p>Si el usuario admin NO tiene el rol de administrador, ejecuta este SQL:</p>";
            echo "<pre>";
            echo "UPDATE usuarios \n";
            echo "SET rol_id = (SELECT id FROM roles WHERE nombre = 'admin') \n";
            echo "WHERE username = 'admin';";
            echo "</pre>";
            echo "<p>O usa este enlace: <a href='diagnostico_roles.php?fix=1' style='color: #4ec9b0; font-weight: bold;'>🔧 CORREGIR AUTOMÁTICAMENTE</a></p>";
            echo "</div>";
            
            // Corrección automática
            if (isset($_GET['fix']) && $_GET['fix'] == '1') {
                echo "<h2>7. Ejecutando Corrección...</h2>";
                try {
                    $stmt_fix = $conn->prepare("UPDATE usuarios SET rol_id = (SELECT id FROM roles WHERE nombre = 'admin') WHERE username = 'admin'");
                    $stmt_fix->execute();
                    echo "<div class='info-box success'>✅ Corrección aplicada. Recarga la página para verificar.</div>";
                    echo "<script>setTimeout(function(){ window.location.href = 'diagnostico_roles.php'; }, 2000);</script>";
                } catch(PDOException $e) {
                    echo "<div class='info-box error'>❌ Error al corregir: " . $e->getMessage() . "</div>";
                }
            }
            
        } catch(PDOException $e) {
            echo "<div class='info-box error'>❌ Error de conexión: " . $e->getMessage() . "</div>";
        }
        ?>
        
        <div style="margin-top: 40px; padding-top: 20px; border-top: 2px solid #4ec9b0; text-align: center; color: #888;">
            <p>MISKY - Sistema de IA Veterinaria | Diagnóstico de Roles</p>
        </div>
    </div>
</body>
</html>
