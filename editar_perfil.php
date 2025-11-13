<?php 
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Conexión a la base de datos
$host = "localhost";
$dbname = "misky_vet";
$username = "root";
$password = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Obtener datos del usuario
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE id = :user_id");
    $stmt->execute([':user_id' => $_SESSION['user_id']]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $_SESSION['error'] = "Error al cargar los datos: " . $e->getMessage();
    header("Location: mi_perfil.php");
    exit();
}

include("includes/header.php");
?>

<link rel="stylesheet" href="css/perfil.css">

<div class="container-fluid py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-xl-5">
            
            <!-- Header -->
            <div class="page-header text-center mb-5">
                <h1 class="page-title">
                    <span class="icon">✏️</span>
                    Editar Perfil
                </h1>
                <p class="page-subtitle">Actualiza tu información personal</p>
            </div>

            <!-- Formulario de Edición -->
            <div class="form-card">
                <form action="actualizar_perfil.php" method="POST" id="formEditarPerfil">
                    
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">👤</span>
                            Información Personal
                        </h3>
                        
                        <div class="form-group-custom">
                            <label for="username">Nombre de Usuario</label>
                            <input 
                                type="text" 
                                name="username" 
                                id="username" 
                                value="<?php echo htmlspecialchars($usuario['username']); ?>"
                                required
                                minlength="3"
                                maxlength="50"
                                placeholder="Tu nombre de usuario">
                            <small class="form-text">Mínimo 3 caracteres</small>
                        </div>

                        <div class="form-group-custom">
                            <label for="email">Correo Electrónico</label>
                            <input 
                                type="email" 
                                name="email" 
                                id="email" 
                                value="<?php echo htmlspecialchars($usuario['email']); ?>"
                                required
                                placeholder="tu@email.com">
                            <small class="form-text">Usaremos este email para notificaciones</small>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">🔒</span>
                            Cambiar Contraseña
                        </h3>
                        
                        <p class="info-text">
                            💡 Deja estos campos en blanco si no deseas cambiar tu contraseña
                        </p>

                        <div class="form-group-custom">
                            <label for="password_actual">Contraseña Actual</label>
                            <input 
                                type="password" 
                                name="password_actual" 
                                id="password_actual" 
                                placeholder="Tu contraseña actual">
                            <small class="form-text">Requerido solo si cambias la contraseña</small>
                        </div>

                        <div class="form-group-custom">
                            <label for="password_nueva">Nueva Contraseña</label>
                            <input 
                                type="password" 
                                name="password_nueva" 
                                id="password_nueva" 
                                minlength="6"
                                placeholder="Mínimo 6 caracteres">
                        </div>

                        <div class="form-group-custom">
                            <label for="password_confirmar">Confirmar Nueva Contraseña</label>
                            <input 
                                type="password" 
                                name="password_confirmar" 
                                id="password_confirmar" 
                                placeholder="Repite la nueva contraseña">
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="form-actions">
                        <a href="mi_perfil.php" class="btn-secondary">
                            ← Cancelar
                        </a>
                        <button type="submit" class="btn-primary">
                            ✓ Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<script>
// Validación de contraseñas
document.getElementById('formEditarPerfil').addEventListener('submit', function(e) {
    const passNueva = document.getElementById('password_nueva').value;
    const passConfirmar = document.getElementById('password_confirmar').value;
    const passActual = document.getElementById('password_actual').value;
    
    // Si están intentando cambiar la contraseña
    if (passNueva || passConfirmar) {
        if (!passActual) {
            e.preventDefault();
            alert('⚠️ Debes ingresar tu contraseña actual para cambiarla');
            document.getElementById('password_actual').focus();
            return false;
        }
        
        if (passNueva !== passConfirmar) {
            e.preventDefault();
            alert('⚠️ Las contraseñas nuevas no coinciden');
            document.getElementById('password_confirmar').focus();
            return false;
        }
        
        if (passNueva.length < 6) {
            e.preventDefault();
            alert('⚠️ La nueva contraseña debe tener al menos 6 caracteres');
            document.getElementById('password_nueva').focus();
            return false;
        }
    }
    
    return true;
});
</script>

<?php include("includes/footer.php"); ?>
