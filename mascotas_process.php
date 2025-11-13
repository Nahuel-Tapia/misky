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
        $action = $_POST['action'] ?? 'crear';
        $usuario_id = $_SESSION['user_id'];
        
        // ELIMINAR MASCOTA
        if ($action == 'eliminar') {
            $mascota_id = $_POST['id'];
            
            // Verificar que la mascota pertenece al usuario
            $stmt = $conn->prepare("SELECT foto FROM mascotas WHERE id = :id AND usuario_id = :usuario_id");
            $stmt->execute([':id' => $mascota_id, ':usuario_id' => $usuario_id]);
            $mascota = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($mascota) {
                // Eliminar foto si existe
                if ($mascota['foto'] && file_exists($mascota['foto'])) {
                    unlink($mascota['foto']);
                }
                
                // Eliminar registro
                $stmt = $conn->prepare("DELETE FROM mascotas WHERE id = :id AND usuario_id = :usuario_id");
                $stmt->execute([':id' => $mascota_id, ':usuario_id' => $usuario_id]);
                
                $_SESSION['success'] = "Mascota eliminada correctamente";
            } else {
                $_SESSION['error'] = "Mascota no encontrada";
            }
            
            header("Location: mis_mascotas.php");
            exit();
        }
        
        // EDITAR O CREAR - Procesar datos del formulario
        $nombre = $_POST['nombre'];
        $especie = $_POST['especie'];
        $raza = $_POST['raza'] ?? null;
        $sexo = $_POST['sexo'];
        $color = $_POST['color'] ?? null;
        $microchip = $_POST['microchip'] ?? null;
        $fecha_nacimiento = !empty($_POST['fecha_nacimiento']) ? $_POST['fecha_nacimiento'] : null;
        $edad_anos = !empty($_POST['edad_anos']) ? $_POST['edad_anos'] : null;
        $edad_meses = !empty($_POST['edad_meses']) ? $_POST['edad_meses'] : null;
        $peso = !empty($_POST['peso']) ? $_POST['peso'] : null;
        $esterilizado = isset($_POST['esterilizado']) ? 1 : 0;
        $vacunado = isset($_POST['vacunado']) ? 1 : 0;
        $alergias = $_POST['alergias'] ?? null;
        $enfermedades = $_POST['enfermedades'] ?? null;
        $medicamentos = $_POST['medicamentos'] ?? null;
        $notas = $_POST['notas'] ?? null;
        
        // Manejo de la foto
        $foto_nombre = null;
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
            $upload_dir = 'uploads/mascotas/';
            
            // Crear directorio si no existe
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array(strtolower($file_extension), $allowed_extensions)) {
                // Generar nombre único
                $foto_nombre = 'mascota_' . $usuario_id . '_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $foto_nombre;
                
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                    $foto_nombre = $upload_path;
                } else {
                    $foto_nombre = null;
                }
            }
        }
        
        // EDITAR MASCOTA
        if ($action == 'editar') {
            $mascota_id = $_POST['id'];
            
            // Verificar que la mascota pertenece al usuario
            $stmt = $conn->prepare("SELECT foto FROM mascotas WHERE id = :id AND usuario_id = :usuario_id");
            $stmt->execute([':id' => $mascota_id, ':usuario_id' => $usuario_id]);
            $mascota_actual = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$mascota_actual) {
                $_SESSION['error'] = "Mascota no encontrada";
                header("Location: mis_mascotas.php");
                exit();
            }
            
            // Si no se subió nueva foto, mantener la actual
            if (!$foto_nombre) {
                $foto_nombre = $mascota_actual['foto'];
            } else {
                // Eliminar foto anterior si existe
                if ($mascota_actual['foto'] && file_exists($mascota_actual['foto'])) {
                    unlink($mascota_actual['foto']);
                }
            }
            
            // Actualizar registro
            $sql = "UPDATE mascotas SET
                nombre = :nombre, especie = :especie, raza = :raza, sexo = :sexo,
                color = :color, microchip = :microchip, fecha_nacimiento = :fecha_nacimiento,
                edad_anos = :edad_anos, edad_meses = :edad_meses, peso = :peso,
                esterilizado = :esterilizado, vacunado = :vacunado,
                alergias = :alergias, enfermedades = :enfermedades,
                medicamentos = :medicamentos, notas = :notas, foto = :foto
                WHERE id = :id AND usuario_id = :usuario_id";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':nombre' => $nombre,
                ':especie' => $especie,
                ':raza' => $raza,
                ':sexo' => $sexo,
                ':color' => $color,
                ':microchip' => $microchip,
                ':fecha_nacimiento' => $fecha_nacimiento,
                ':edad_anos' => $edad_anos,
                ':edad_meses' => $edad_meses,
                ':peso' => $peso,
                ':esterilizado' => $esterilizado,
                ':vacunado' => $vacunado,
                ':alergias' => $alergias,
                ':enfermedades' => $enfermedades,
                ':medicamentos' => $medicamentos,
                ':notas' => $notas,
                ':foto' => $foto_nombre,
                ':id' => $mascota_id,
                ':usuario_id' => $usuario_id
            ]);
            
            $_SESSION['success'] = "¡Mascota actualizada exitosamente! ✅";
            header("Location: ver_mascota.php?id=" . $mascota_id);
            exit();
        }
        
        // CREAR MASCOTA (acción por defecto)
        $sql = "INSERT INTO mascotas (
            usuario_id, nombre, especie, raza, sexo, color, microchip,
            fecha_nacimiento, edad_anos, edad_meses, peso, esterilizado, vacunado,
            alergias, enfermedades, medicamentos, notas, foto
        ) VALUES (
            :usuario_id, :nombre, :especie, :raza, :sexo, :color, :microchip,
            :fecha_nacimiento, :edad_anos, :edad_meses, :peso, :esterilizado, :vacunado,
            :alergias, :enfermedades, :medicamentos, :notas, :foto
        )";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':usuario_id' => $usuario_id,
            ':nombre' => $nombre,
            ':especie' => $especie,
            ':raza' => $raza,
            ':sexo' => $sexo,
            ':color' => $color,
            ':microchip' => $microchip,
            ':fecha_nacimiento' => $fecha_nacimiento,
            ':edad_anos' => $edad_anos,
            ':edad_meses' => $edad_meses,
            ':peso' => $peso,
            ':esterilizado' => $esterilizado,
            ':vacunado' => $vacunado,
            ':alergias' => $alergias,
            ':enfermedades' => $enfermedades,
            ':medicamentos' => $medicamentos,
            ':notas' => $notas,
            ':foto' => $foto_nombre
        ]);
        
        $_SESSION['success'] = "¡Mascota registrada exitosamente! 🎉";
        header("Location: mis_mascotas.php");
        exit();
    }
    
} catch(PDOException $e) {
    $_SESSION['error'] = "Error al procesar la solicitud: " . $e->getMessage();
    header("Location: " . ($_POST['action'] == 'editar' ? 'editar_mascota.php?id=' . $_POST['id'] : 'agregar_mascota.php'));
    exit();
}
?>
