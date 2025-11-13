<?php 
session_start();
require_once 'includes/permisos.php';

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    // Si no está logueado, redirigir al login
    header("Location: login.php");
    exit();
}

// Obtener información del rol
$es_admin = esAdmin();
$es_veterinario = esVeterinario();

// Si está logueado, continuar mostrando el contenido
include("includes/header.php");
?>
<div class="container p-5">
    <div class="row">
        <div class="col-md-12">
            <div class="jumbotron text-center" style="background: linear-gradient(135deg, #4ec9b0 0%, #5a9b8e 100%); color: white; border-radius: 15px;">
                <h1 class="display-4">🐾 Bienvenido a MISKY</h1>
                <p class="lead">Sistema de Inteligencia Artificial Veterinaria</p>
                <hr class="my-4" style="border-color: rgba(255,255,255,0.3);">
                <p>Hola, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>! Estás conectado al sistema.</p>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm" style="border-radius: 15px; border: 2px solid #4ec9b0;">
                <div class="card-body text-center">
                    <div style="font-size: 3rem; color: #4ec9b0;">🏥</div>
                    <h5 class="card-title mt-3">Consultas IA</h5>
                    <p class="card-text">Realiza consultas veterinarias con inteligencia artificial</p>
                    <a href="#" class="btn btn-outline-primary" style="border-color: #4ec9b0; color: #4ec9b0;">Próximamente</a>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm" style="border-radius: 15px; border: 2px solid #4ec9b0;">
                <div class="card-body text-center">
                    <div style="font-size: 3rem; color: #4ec9b0;">🐶</div>
                    <h5 class="card-title mt-3">Mis Mascotas</h5>
                    <p class="card-text">Gestiona el perfil de tus mascotas</p>
                    <a href="mis_mascotas.php" class="btn btn-outline-primary" style="border-color: #4ec9b0; color: #4ec9b0;">Ver Mascotas</a>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm" style="border-radius: 15px; border: 2px solid #4ec9b0;">
                <div class="card-body text-center">
                    <div style="font-size: 3rem; color: #4ec9b0;">📋</div>
                    <h5 class="card-title mt-3">Historial</h5>
                    <p class="card-text">Revisa el historial de consultas y diagnósticos</p>
                    <a href="historial.php" class="btn btn-outline-primary" style="border-color: #4ec9b0; color: #4ec9b0;">Ver Historial</a>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm" style="border-radius: 15px; border: 2px solid #4ec9b0;">
                <div class="card-body text-center">
                    <div style="font-size: 3rem; color: #4ec9b0;">📅</div>
                    <h5 class="card-title mt-3">Mis Citas</h5>
                    <p class="card-text">Agenda y gestiona tus citas veterinarias</p>
                    <a href="mis_citas.php" class="btn btn-outline-primary" style="border-color: #4ec9b0; color: #4ec9b0;">Ver Citas</a>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm" style="border-radius: 15px; border: 2px solid #4ec9b0;">
                <div class="card-body text-center">
                    <div style="font-size: 3rem; color: #4ec9b0;">🔔</div>
                    <h5 class="card-title mt-3">Recordatorios</h5>
                    <p class="card-text">Gestiona tus recordatorios y notificaciones</p>
                    <a href="recordatorios.php" class="btn btn-outline-primary" style="border-color: #4ec9b0; color: #4ec9b0;">Ver Recordatorios</a>
                </div>
            </div>
        </div>

        <?php if($es_veterinario): ?>
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm" style="border-radius: 15px; border: 2px solid #4ec9b0;">
                <div class="card-body text-center">
                    <div style="font-size: 3rem; color: #4ec9b0;">👨‍⚕️</div>
                    <h5 class="card-title mt-3">Gestión Médica</h5>
                    <p class="card-text">Administra consultas y diagnósticos médicos</p>
                    <a href="consultas_medicas.php" class="btn btn-outline-primary" style="border-color: #4ec9b0; color: #4ec9b0;">Gestionar</a>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm" style="border-radius: 15px; border: 2px solid #4ec9b0;">
                <div class="card-body text-center">
                    <div style="font-size: 3rem; color: #4ec9b0;">📋</div>
                    <h5 class="card-title mt-3">Agenda de Citas</h5>
                    <p class="card-text">Gestiona todas las citas de la clínica</p>
                    <a href="gestionar_citas.php" class="btn btn-outline-primary" style="border-color: #4ec9b0; color: #4ec9b0;">Ver Agenda</a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm" style="border-radius: 15px; border: 2px solid <?php echo $es_admin ? '#4ec9b0' : '#ccc'; ?>; <?php echo !$es_admin ? 'opacity: 0.6;' : ''; ?>">
                <div class="card-body text-center">
                    <div style="font-size: 3rem; color: <?php echo $es_admin ? '#4ec9b0' : '#999'; ?>;">👑</div>
                    <h5 class="card-title mt-3">
                        Gestión de Roles
                        <?php if(!$es_admin): ?>
                            <span style="font-size: 0.8rem; color: #ff6b6b;">🔒</span>
                        <?php endif; ?>
                    </h5>
                    <p class="card-text">Administra roles y permisos del sistema</p>
                    <?php if($es_admin): ?>
                        <a href="roles.php" class="btn btn-outline-primary" style="border-color: #4ec9b0; color: #4ec9b0;">Administrar</a>
                    <?php else: ?>
                        <button class="btn btn-outline-secondary" disabled style="cursor: not-allowed;" title="Solo administradores">
                            🔒 Solo Admin
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm" style="border-radius: 15px; border: 2px solid #4ec9b0;">
                <div class="card-body text-center">
                    <div style="font-size: 3rem; color: #4ec9b0;">👤</div>
                    <h5 class="card-title mt-3">Mi Perfil</h5>
                    <p class="card-text">Administra tu cuenta y configuración</p>
                    <a href="mi_perfil.php" class="btn btn-outline-primary" style="border-color: #4ec9b0; color: #4ec9b0;">Ver Perfil</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-5">
        <div class="col-md-12">
            <div class="card" style="background: #f8f9fa; border-radius: 15px;">
                <div class="card-body">
                    <h5 class="card-title">ℹ️ Acerca de MISKY</h5>
                    <p class="card-text">
                        MISKY es un sistema de inteligencia artificial diseñado para asistir en diagnósticos veterinarios.
                        Nuestra plataforma combina tecnología de vanguardia con el conocimiento veterinario para proporcionar
                        análisis rápidos y precisos sobre la salud de tus mascotas.
                    </p>
                    <ul>
                        <li>🔍 Análisis de síntomas en tiempo real</li>
                        <li>💊 Recomendaciones de tratamiento</li>
                        <li>📱 Acceso desde cualquier dispositivo</li>
                        <li>🔒 Información segura y protegida</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include("includes/footer.php")?>

