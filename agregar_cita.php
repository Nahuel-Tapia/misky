<?php 
session_start();

// Verificar sesión
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Conexión a la base de datos
$conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Obtener mascotas del usuario
$stmt_mascotas = $conn->prepare("SELECT id, nombre, especie, raza FROM mascotas WHERE usuario_id = :user_id ORDER BY nombre");
$stmt_mascotas->execute([':user_id' => $_SESSION['user_id']]);
$mascotas = $stmt_mascotas->fetchAll(PDO::FETCH_ASSOC);

// Obtener veterinarios disponibles
$stmt_vets = $conn->prepare("
    SELECT u.id, u.username, u.email 
    FROM usuarios u 
    JOIN roles r ON u.rol_id = r.id 
    WHERE r.nombre IN ('veterinario', 'admin')
    ORDER BY u.username
");
$stmt_vets->execute();
$veterinarios = $stmt_vets->fetchAll(PDO::FETCH_ASSOC);

include("includes/header.php");
?>

<link rel="stylesheet" href="css/mascotas.css">

<div class="container-fluid py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <!-- Encabezado -->
            <div class="page-header text-center mb-5">
                <h1 class="page-title">
                    <span class="icon">📅</span>
                    Solicitar Nueva Cita
                </h1>
                <p class="page-subtitle">Agenda una consulta para tu mascota</p>
            </div>

            <?php if (empty($mascotas)): ?>
                <div class="alert alert-warning">
                    <strong>⚠️ No tienes mascotas registradas</strong><br>
                    Debes <a href="agregar_mascota.php">registrar una mascota</a> antes de solicitar una cita.
                </div>
            <?php else: ?>
            
            <!-- Formulario -->
            <div class="form-card">
                <form action="citas_process.php" method="POST" id="formCita">
                    <input type="hidden" name="action" value="crear">
                    
                    <!-- Sección: Información de la Cita -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">🐾</span>
                            Información de la Cita
                        </h3>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group-custom">
                                    <label for="mascota_id">Mascota *</label>
                                    <select name="mascota_id" id="mascota_id" required>
                                        <option value="">Seleccionar mascota...</option>
                                        <?php foreach ($mascotas as $mascota): ?>
                                            <option value="<?php echo $mascota['id']; ?>">
                                                <?php echo htmlspecialchars($mascota['nombre']); ?> 
                                                (<?php echo htmlspecialchars($mascota['especie']); ?>
                                                <?php echo $mascota['raza'] ? ' - ' . htmlspecialchars($mascota['raza']) : ''; ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="fecha_hora">Fecha y Hora *</label>
                                    <input type="datetime-local" name="fecha_hora" id="fecha_hora" required 
                                           min="<?php echo date('Y-m-d\TH:i'); ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="tipo_cita">Tipo de Cita *</label>
                                    <select name="tipo_cita" id="tipo_cita" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="consulta">🏥 Consulta General</option>
                                        <option value="vacunacion">💉 Vacunación</option>
                                        <option value="control">📋 Control de Rutina</option>
                                        <option value="emergencia">🚨 Emergencia</option>
                                        <option value="cirugia">🔪 Cirugía</option>
                                        <option value="estetica">✂️ Estética</option>
                                        <option value="otro">📝 Otro</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="veterinario_id">Veterinario (Opcional)</label>
                                    <select name="veterinario_id" id="veterinario_id">
                                        <option value="">Cualquier veterinario disponible</option>
                                        <?php foreach ($veterinarios as $vet): ?>
                                            <option value="<?php echo $vet['id']; ?>">
                                                👨‍⚕️ Dr/a. <?php echo htmlspecialchars($vet['username']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="duracion_minutos">Duración Estimada</label>
                                    <select name="duracion_minutos" id="duracion_minutos">
                                        <option value="15">15 minutos</option>
                                        <option value="30" selected>30 minutos</option>
                                        <option value="45">45 minutos</option>
                                        <option value="60">1 hora</option>
                                        <option value="90">1.5 horas</option>
                                        <option value="120">2 horas</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label for="motivo">Motivo de la Consulta *</label>
                            <textarea name="motivo" id="motivo" rows="4" required 
                                      placeholder="Describe el motivo de la consulta, síntomas observados, comportamiento inusual, etc."></textarea>
                        </div>

                        <div class="form-group-custom">
                            <label for="observaciones">Observaciones Adicionales</label>
                            <textarea name="observaciones" id="observaciones" rows="3" 
                                      placeholder="Información adicional que pueda ser relevante..."></textarea>
                        </div>
                    </div>

                    <!-- Sección: Recordatorio Automático -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">🔔</span>
                            Recordatorio Automático
                        </h3>
                        
                        <div class="form-check-custom">
                            <input type="checkbox" name="crear_recordatorio" id="crear_recordatorio" value="1" checked>
                            <label for="crear_recordatorio">Crear recordatorio automático para esta cita</label>
                        </div>
                        
                        <div id="recordatorio_config" class="mt-3">
                            <div class="form-group-custom">
                                <label for="recordatorio_dias">Recordar con antelación</label>
                                <select name="recordatorio_dias" id="recordatorio_dias">
                                    <option value="0">El mismo día</option>
                                    <option value="1" selected>1 día antes</option>
                                    <option value="2">2 días antes</option>
                                    <option value="3">3 días antes</option>
                                    <option value="7">1 semana antes</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Información Importante -->
                    <div class="alert alert-info" style="background: #e7f3ff; border-left: 4px solid #4ec9b0; color: #2d2d2d;">
                        <strong>ℹ️ Información:</strong>
                        <ul style="margin: 10px 0 0 0; padding-left: 20px;">
                            <li>Tu cita quedará en estado "Pendiente" hasta que sea confirmada por la clínica.</li>
                            <li>Recibirás un recordatorio automático antes de tu cita.</li>
                            <li>Puedes cancelar o reprogramar tu cita desde "Mis Citas".</li>
                        </ul>
                    </div>

                    <!-- Botones de acción -->
                    <div class="form-actions">
                        <a href="mis_citas.php" class="btn-cancel">
                            Cancelar
                        </a>
                        <button type="submit" class="btn-submit">
                            <span>📅</span> Solicitar Cita
                        </button>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Configurar fecha mínima (hoy)
document.getElementById('fecha_hora').min = new Date().toISOString().slice(0,16);

// Mostrar/ocultar configuración de recordatorio
document.getElementById('crear_recordatorio').addEventListener('change', function() {
    document.getElementById('recordatorio_config').style.display = this.checked ? 'block' : 'none';
});
</script>

<?php include("includes/footer.php"); ?>
