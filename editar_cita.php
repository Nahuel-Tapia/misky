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

// Obtener ID de la cita
$cita_id = $_GET['id'] ?? null;

if (!$cita_id) {
    header("Location: mis_citas.php");
    exit();
}

// Obtener datos de la cita
$stmt = $conn->prepare("
    SELECT c.*, m.nombre as mascota_nombre
    FROM citas c
    JOIN mascotas m ON c.mascota_id = m.id
    WHERE c.id = :id AND c.usuario_id = :user_id
");
$stmt->execute([
    ':id' => $cita_id,
    ':user_id' => $_SESSION['user_id']
]);
$cita = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cita) {
    $_SESSION['error'] = "Cita no encontrada o no tienes permiso para editarla.";
    header("Location: mis_citas.php");
    exit();
}

// Verificar que se pueda editar
if (!in_array($cita['estado'], ['pendiente', 'confirmada'])) {
    $_SESSION['error'] = "No puedes editar una cita con estado '{$cita['estado']}'.";
    header("Location: mis_citas.php");
    exit();
}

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

// Verificar si tiene recordatorio asociado
$stmt_recordatorio = $conn->prepare("
    SELECT notificar_con_antelacion_dias FROM recordatorios WHERE cita_id = :cita_id
");
$stmt_recordatorio->execute([':cita_id' => $cita_id]);
$recordatorio = $stmt_recordatorio->fetch(PDO::FETCH_ASSOC);

include("includes/header.php");
?>

<link rel="stylesheet" href="css/mascotas.css">

<div class="container-fluid py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <!-- Encabezado -->
            <div class="page-header text-center mb-5">
                <h1 class="page-title">
                    <span class="icon">✏️</span>
                    Editar Cita
                </h1>
                <p class="page-subtitle">Modifica los detalles de tu cita para <?php echo htmlspecialchars($cita['mascota_nombre']); ?></p>
            </div>

            <!-- Formulario -->
            <div class="form-card">
                <form action="citas_process.php" method="POST" id="formCita">
                    <input type="hidden" name="action" value="editar">
                    <input type="hidden" name="cita_id" value="<?php echo $cita['id']; ?>">
                    
                    <!-- Estado actual -->
                    <div class="alert alert-info" style="background: #e7f3ff; border-left: 4px solid #4ec9b0; color: #2d2d2d; margin-bottom: 25px;">
                        <strong>Estado actual:</strong> 
                        <span style="text-transform: uppercase; font-weight: bold;">
                            <?php echo str_replace('_', ' ', $cita['estado']); ?>
                        </span>
                    </div>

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
                                    <select name="mascota_id" id="mascota_id" required disabled>
                                        <?php foreach ($mascotas as $mascota): ?>
                                            <option value="<?php echo $mascota['id']; ?>" 
                                                    <?php echo $mascota['id'] == $cita['mascota_id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($mascota['nombre']); ?> 
                                                (<?php echo htmlspecialchars($mascota['especie']); ?>
                                                <?php echo $mascota['raza'] ? ' - ' . htmlspecialchars($mascota['raza']) : ''; ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small style="color: #888; font-size: 12px;">La mascota no se puede cambiar. Cancela y crea una nueva cita si necesitas cambiarla.</small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="fecha_hora">Fecha y Hora *</label>
                                    <input type="datetime-local" name="fecha_hora" id="fecha_hora" required 
                                           min="<?php echo date('Y-m-d\TH:i'); ?>"
                                           value="<?php echo date('Y-m-d\TH:i', strtotime($cita['fecha_hora'])); ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="tipo_cita">Tipo de Cita *</label>
                                    <select name="tipo_cita" id="tipo_cita" required>
                                        <option value="consulta" <?php echo $cita['tipo_cita'] == 'consulta' ? 'selected' : ''; ?>>🏥 Consulta General</option>
                                        <option value="vacunacion" <?php echo $cita['tipo_cita'] == 'vacunacion' ? 'selected' : ''; ?>>💉 Vacunación</option>
                                        <option value="control" <?php echo $cita['tipo_cita'] == 'control' ? 'selected' : ''; ?>>📋 Control de Rutina</option>
                                        <option value="emergencia" <?php echo $cita['tipo_cita'] == 'emergencia' ? 'selected' : ''; ?>>🚨 Emergencia</option>
                                        <option value="cirugia" <?php echo $cita['tipo_cita'] == 'cirugia' ? 'selected' : ''; ?>>🔪 Cirugía</option>
                                        <option value="estetica" <?php echo $cita['tipo_cita'] == 'estetica' ? 'selected' : ''; ?>>✂️ Estética</option>
                                        <option value="otro" <?php echo $cita['tipo_cita'] == 'otro' ? 'selected' : ''; ?>>📝 Otro</option>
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
                                            <option value="<?php echo $vet['id']; ?>"
                                                    <?php echo $vet['id'] == $cita['veterinario_id'] ? 'selected' : ''; ?>>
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
                                        <option value="15" <?php echo $cita['duracion_minutos'] == 15 ? 'selected' : ''; ?>>15 minutos</option>
                                        <option value="30" <?php echo $cita['duracion_minutos'] == 30 ? 'selected' : ''; ?>>30 minutos</option>
                                        <option value="45" <?php echo $cita['duracion_minutos'] == 45 ? 'selected' : ''; ?>>45 minutos</option>
                                        <option value="60" <?php echo $cita['duracion_minutos'] == 60 ? 'selected' : ''; ?>>1 hora</option>
                                        <option value="90" <?php echo $cita['duracion_minutos'] == 90 ? 'selected' : ''; ?>>1.5 horas</option>
                                        <option value="120" <?php echo $cita['duracion_minutos'] == 120 ? 'selected' : ''; ?>>2 horas</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label for="motivo">Motivo de la Consulta *</label>
                            <textarea name="motivo" id="motivo" rows="4" required 
                                      placeholder="Describe el motivo de la consulta, síntomas observados, comportamiento inusual, etc."><?php echo htmlspecialchars($cita['motivo']); ?></textarea>
                        </div>

                        <div class="form-group-custom">
                            <label for="observaciones">Observaciones Adicionales</label>
                            <textarea name="observaciones" id="observaciones" rows="3" 
                                      placeholder="Información adicional que pueda ser relevante..."><?php echo htmlspecialchars($cita['observaciones']); ?></textarea>
                        </div>
                    </div>

                    <!-- Sección: Recordatorio -->
                    <?php if ($recordatorio): ?>
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">🔔</span>
                            Recordatorio Asociado
                        </h3>
                        
                        <div class="form-group-custom">
                            <label for="recordatorio_dias">Recordar con antelación</label>
                            <select name="recordatorio_dias" id="recordatorio_dias">
                                <option value="0" <?php echo $recordatorio['notificar_con_antelacion_dias'] == 0 ? 'selected' : ''; ?>>El mismo día</option>
                                <option value="1" <?php echo $recordatorio['notificar_con_antelacion_dias'] == 1 ? 'selected' : ''; ?>>1 día antes</option>
                                <option value="2" <?php echo $recordatorio['notificar_con_antelacion_dias'] == 2 ? 'selected' : ''; ?>>2 días antes</option>
                                <option value="3" <?php echo $recordatorio['notificar_con_antelacion_dias'] == 3 ? 'selected' : ''; ?>>3 días antes</option>
                                <option value="7" <?php echo $recordatorio['notificar_con_antelacion_dias'] == 7 ? 'selected' : ''; ?>>1 semana antes</option>
                            </select>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Información Importante -->
                    <div class="alert alert-warning" style="background: #fff3cd; border-left: 4px solid #ffc107; color: #2d2d2d;">
                        <strong>⚠️ Importante:</strong>
                        <ul style="margin: 10px 0 0 0; padding-left: 20px;">
                            <li>Los cambios en la fecha requerirán nueva confirmación de la clínica.</li>
                            <li>Si cambias la fecha, el recordatorio se actualizará automáticamente.</li>
                        </ul>
                    </div>

                    <!-- Botones de acción -->
                    <div class="form-actions">
                        <a href="mis_citas.php" class="btn-cancel">
                            Cancelar
                        </a>
                        <button type="submit" class="btn-submit">
                            <span>💾</span> Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
