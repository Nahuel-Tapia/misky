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
    
    // Contar mascotas del usuario
    $stmt_mascotas = $conn->prepare("SELECT COUNT(*) FROM mascotas WHERE usuario_id = :user_id");
    $stmt_mascotas->execute([':user_id' => $_SESSION['user_id']]);
    $total_mascotas = $stmt_mascotas->fetchColumn();
    
} catch(PDOException $e) {
    $error = "Error al cargar los datos: " . $e->getMessage();
}

include("includes/header.php");
?>

<link rel="stylesheet" href="css/perfil.css">

<div class="container-fluid py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            
            <!-- Header -->
            <div class="page-header text-center mb-5">
                <h1 class="page-title">
                    <span class="icon">👤</span>
                    Mi Perfil
                </h1>
                <p class="page-subtitle">Gestiona tu información personal</p>
            </div>

            <!-- Mensajes -->
            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php 
                    echo htmlspecialchars($_SESSION['success']); 
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?php 
                    echo htmlspecialchars($_SESSION['error']); 
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <!-- Tarjetas de Perfil -->
            <div class="profile-grid">
                
                <!-- Tarjeta de Información Personal -->
                <div class="profile-card">
                    <div class="card-header">
                        <h3>
                            <span class="header-icon">ℹ️</span>
                            Información Personal
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="info-row">
                            <span class="info-label">👤 Usuario:</span>
                            <span class="info-value"><?php echo htmlspecialchars($usuario['username']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">📧 Email:</span>
                            <span class="info-value"><?php echo htmlspecialchars($usuario['email']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">📅 Fecha de Registro:</span>
                            <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($usuario['fecha_registro'])); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">🕐 Último Acceso:</span>
                            <span class="info-value">
                                <?php echo $usuario['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($usuario['ultimo_acceso'])) : 'Nunca'; ?>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">✅ Estado:</span>
                            <span class="badge badge-<?php echo $usuario['activo'] ? 'success' : 'danger'; ?>">
                                <?php echo $usuario['activo'] ? 'Activo' : 'Inactivo'; ?>
                            </span>
                        </div>
                    </div>
                    <div class="card-footer">
                        <a href="editar_perfil.php" class="btn btn-primary">
                            ✏️ Editar Perfil
                        </a>
                    </div>
                </div>

                <!-- Tarjeta de Estadísticas -->
                <div class="profile-card">
                    <div class="card-header">
                        <h3>
                            <span class="header-icon">📊</span>
                            Estadísticas
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="stat-item">
                            <div class="stat-icon">🐾</div>
                            <div class="stat-info">
                                <div class="stat-value"><?php echo $total_mascotas; ?></div>
                                <div class="stat-label">Mascotas Registradas</div>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon">⏱️</div>
                            <div class="stat-info">
                                <?php 
                                $fecha_registro = new DateTime($usuario['fecha_registro']);
                                $hoy = new DateTime();
                                $diferencia = $hoy->diff($fecha_registro);
                                ?>
                                <div class="stat-value"><?php echo $diferencia->days; ?></div>
                                <div class="stat-label">Días en MISKY</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <a href="mis_mascotas.php" class="btn btn-secondary">
                            🐾 Ver Mis Mascotas
                        </a>
                    </div>
                </div>

                <!-- Tarjeta de Seguridad -->
                <div class="profile-card">
                    <div class="card-header">
                        <h3>
                            <span class="header-icon">🔒</span>
                            Seguridad
                        </h3>
                    </div>
                    <div class="card-body">
                        <p class="security-info">
                            Mantén tu cuenta segura actualizando tu contraseña periódicamente.
                        </p>
                        <div class="security-actions">
                            <a href="cambiar_password.php" class="btn btn-warning">
                                🔐 Cambiar Contraseña
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Tarjeta de Zona de Peligro -->
                <div class="profile-card danger-zone">
                    <div class="card-header">
                        <h3>
                            <span class="header-icon">⚠️</span>
                            Zona de Peligro
                        </h3>
                    </div>
                    <div class="card-body">
                        <p class="danger-info">
                            ⚠️ <strong>Eliminar tu cuenta es permanente.</strong> Todos tus datos, incluyendo mascotas e historial, serán eliminados.
                        </p>
                        <button onclick="confirmarEliminacion()" class="btn btn-danger">
                            🗑️ Eliminar Cuenta
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Modal de Confirmación -->
<div id="modalEliminar" class="modal">
    <div class="modal-content">
        <h2>⚠️ Confirmar Eliminación</h2>
        <p>¿Estás seguro de que deseas eliminar tu cuenta?</p>
        <p><strong>Esta acción NO se puede deshacer.</strong></p>
        <p>Se eliminarán:</p>
        <ul>
            <li>🐾 <?php echo $total_mascotas; ?> mascota(s)</li>
            <li>📋 Todo tu historial</li>
            <li>📊 Todas tus consultas</li>
        </ul>
        <form action="eliminar_cuenta.php" method="POST">
            <div class="form-group">
                <label>Escribe tu contraseña para confirmar:</label>
                <input type="password" name="password_confirm" required class="form-control">
            </div>
            <div class="modal-actions">
                <button type="button" onclick="cerrarModal()" class="btn btn-secondary">Cancelar</button>
                <button type="submit" class="btn btn-danger">Eliminar Definitivamente</button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmarEliminacion() {
    document.getElementById('modalEliminar').style.display = 'flex';
}

function cerrarModal() {
    document.getElementById('modalEliminar').style.display = 'none';
}

// Cerrar modal al hacer click fuera
window.onclick = function(event) {
    const modal = document.getElementById('modalEliminar');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>

<?php include("includes/footer.php"); ?>
