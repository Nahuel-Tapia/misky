<?php
session_start();

// Verificar sesión
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

require_once 'includes/permisos.php';

// Solo veterinarios y admins
if (!esVeterinario() && !esAdmin()) {
    $_SESSION['error'] = "No tienes permiso para acceder a esta sección.";
    header("Location: index.php");
    exit();
}

// Conexión a la base de datos
$conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Obtener ID si es edición
$recordatorio_id = $_GET['id'] ?? null;
$recordatorio = null;

if ($recordatorio_id) {
    $stmt = $conn->prepare("
        SELECT r.*, m.nombre as mascota_nombre
        FROM recordatorios r
        LEFT JOIN mascotas m ON r.mascota_id = m.id
        WHERE r.id = :id
    ");
    $stmt->execute([':id' => $recordatorio_id]);
    $recordatorio = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$recordatorio) {
        $_SESSION['error'] = "Recordatorio no encontrado.";
        header("Location: recordatorios.php");
        exit();
    }
}

// Obtener usuarios
$stmt_users = $conn->prepare("SELECT id, username, email FROM usuarios ORDER BY username");
$stmt_users->execute();
$usuarios = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

// Obtener mascotas (todas)
$stmt_mascotas = $conn->prepare("
    SELECT m.id, m.nombre, m.especie, u.username as dueno
    FROM mascotas m
    JOIN usuarios u ON m.usuario_id = u.id
    ORDER BY u.username, m.nombre
");
$stmt_mascotas->execute();
$mascotas = $stmt_mascotas->fetchAll(PDO::FETCH_ASSOC);

// Obtener citas disponibles
$stmt_citas = $conn->prepare("
    SELECT c.id, c.fecha_hora, c.tipo_cita, m.nombre as mascota, u.username as dueno
    FROM citas c
    JOIN mascotas m ON c.mascota_id = m.id
    JOIN usuarios u ON c.usuario_id = u.id
    WHERE c.estado IN ('pendiente', 'confirmada')
    ORDER BY c.fecha_hora DESC
");
$stmt_citas->execute();
$citas = $stmt_citas->fetchAll(PDO::FETCH_ASSOC);

// Obtener consultas recientes
$stmt_consultas = $conn->prepare("
    SELECT cons.id, cons.fecha_consulta, m.nombre as mascota, u.username as dueno, cons.diagnostico_medico
    FROM consultas_ia cons
    JOIN mascotas m ON cons.mascota_id = m.id
    JOIN usuarios u ON m.usuario_id = u.id
    ORDER BY cons.fecha_consulta DESC
    LIMIT 50
");
$stmt_consultas->execute();
$consultas = $stmt_consultas->fetchAll(PDO::FETCH_ASSOC);

include("includes/header.php");
?>

<link rel="stylesheet" href="css/mascotas.css">

<div class="container-fluid py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            
            <!-- Encabezado -->
            <div class="page-header text-center mb-5">
                <h1 class="page-title">
                    <span class="icon">🔔</span>
                    <?php echo $recordatorio ? 'Editar Recordatorio' : 'Crear Recordatorio'; ?>
                </h1>
                <p class="page-subtitle">Gestión manual de recordatorios</p>
            </div>

            <!-- Formulario -->
            <div class="form-card">
                <form action="recordatorios_process.php" method="POST">
                    <input type="hidden" name="action" value="<?php echo $recordatorio ? 'editar' : 'crear'; ?>">
                    <?php if ($recordatorio): ?>
                        <input type="hidden" name="recordatorio_id" value="<?php echo $recordatorio['id']; ?>">
                    <?php endif; ?>
                    
                    <!-- Información Básica -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">📝</span>
                            Información del Recordatorio
                        </h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="usuario_id">Usuario * <?php if($recordatorio): ?>(bloqueado)<?php endif; ?></label>
                                    <select name="usuario_id" id="usuario_id" required <?php echo $recordatorio ? 'disabled' : ''; ?>>
                                        <option value="">Seleccionar usuario...</option>
                                        <?php foreach ($usuarios as $user): ?>
                                            <option value="<?php echo $user['id']; ?>"
                                                    <?php echo ($recordatorio && $recordatorio['usuario_id'] == $user['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($user['username']); ?> (<?php echo htmlspecialchars($user['email']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if ($recordatorio): ?>
                                        <input type="hidden" name="usuario_id" value="<?php echo $recordatorio['usuario_id']; ?>">
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="mascota_id">Mascota (Opcional)</label>
                                    <select name="mascota_id" id="mascota_id">
                                        <option value="">Sin mascota específica...</option>
                                        <?php foreach ($mascotas as $mascota): ?>
                                            <option value="<?php echo $mascota['id']; ?>"
                                                    <?php echo ($recordatorio && $recordatorio['mascota_id'] == $mascota['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($mascota['nombre']); ?> (<?php echo htmlspecialchars($mascota['especie']); ?>) - 
                                                Dueño: <?php echo htmlspecialchars($mascota['dueno']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="tipo">Tipo *</label>
                                    <select name="tipo" id="tipo" required>
                                        <option value="">Seleccionar tipo...</option>
                                        <option value="cita" <?php echo ($recordatorio && $recordatorio['tipo'] == 'cita') ? 'selected' : ''; ?>>📅 Cita</option>
                                        <option value="vacuna" <?php echo ($recordatorio && $recordatorio['tipo'] == 'vacuna') ? 'selected' : ''; ?>>💉 Vacuna</option>
                                        <option value="control" <?php echo ($recordatorio && $recordatorio['tipo'] == 'control') ? 'selected' : ''; ?>>📋 Control</option>
                                        <option value="medicacion" <?php echo ($recordatorio && $recordatorio['tipo'] == 'medicacion') ? 'selected' : ''; ?>>💊 Medicación</option>
                                        <option value="desparasitacion" <?php echo ($recordatorio && $recordatorio['tipo'] == 'desparasitacion') ? 'selected' : ''; ?>>🐛 Desparasitación</option>
                                        <option value="otro" <?php echo ($recordatorio && $recordatorio['tipo'] == 'otro') ? 'selected' : ''; ?>>🔔 Otro</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="prioridad">Prioridad *</label>
                                    <select name="prioridad" id="prioridad" required>
                                        <option value="baja" <?php echo ($recordatorio && $recordatorio['prioridad'] == 'baja') ? 'selected' : ''; ?>>Baja</option>
                                        <option value="media" <?php echo ($recordatorio && $recordatorio['prioridad'] == 'media') ? 'selected' : 'selected'; ?>>Media</option>
                                        <option value="alta" <?php echo ($recordatorio && $recordatorio['prioridad'] == 'alta') ? 'selected' : ''; ?>>Alta</option>
                                        <option value="urgente" <?php echo ($recordatorio && $recordatorio['prioridad'] == 'urgente') ? 'selected' : ''; ?>>Urgente</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label for="titulo">Título *</label>
                            <input type="text" name="titulo" id="titulo" required 
                                   value="<?php echo $recordatorio ? htmlspecialchars($recordatorio['titulo']) : ''; ?>"
                                   placeholder="Ej: Recordatorio de vacuna antirrábica">
                        </div>

                        <div class="form-group-custom">
                            <label for="descripcion">Descripción *</label>
                            <textarea name="descripcion" id="descripcion" rows="4" required 
                                      placeholder="Describe los detalles del recordatorio..."><?php echo $recordatorio ? htmlspecialchars($recordatorio['descripcion']) : ''; ?></textarea>
                        </div>
                    </div>

                    <!-- Configuración de Fecha -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">📅</span>
                            Configuración de Fecha
                        </h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="fecha_recordatorio">Fecha y Hora *</label>
                                    <input type="datetime-local" name="fecha_recordatorio" id="fecha_recordatorio" required
                                           value="<?php echo $recordatorio ? date('Y-m-d\TH:i', strtotime($recordatorio['fecha_recordatorio'])) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="notificar_dias">Notificar con (días de antelación)</label>
                                    <input type="number" name="notificar_dias" id="notificar_dias" min="0" max="30"
                                           value="<?php echo $recordatorio ? $recordatorio['notificar_con_antelacion_dias'] : 1; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label for="repetir">Repetir</label>
                            <select name="repetir" id="repetir">
                                <option value="no_repetir" <?php echo ($recordatorio && $recordatorio['repetir'] == 'no_repetir') ? 'selected' : 'selected'; ?>>No repetir</option>
                                <option value="diario" <?php echo ($recordatorio && $recordatorio['repetir'] == 'diario') ? 'selected' : ''; ?>>Diario</option>
                                <option value="semanal" <?php echo ($recordatorio && $recordatorio['repetir'] == 'semanal') ? 'selected' : ''; ?>>Semanal</option>
                                <option value="mensual" <?php echo ($recordatorio && $recordatorio['repetir'] == 'mensual') ? 'selected' : ''; ?>>Mensual</option>
                                <option value="anual" <?php echo ($recordatorio && $recordatorio['repetir'] == 'anual') ? 'selected' : ''; ?>>Anual</option>
                            </select>
                        </div>
                    </div>

                    <!-- Enlaces Opcionales -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">🔗</span>
                            Enlaces (Opcional)
                        </h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="cita_id">Enlazar a Cita</label>
                                    <select name="cita_id" id="cita_id">
                                        <option value="">Sin cita...</option>
                                        <?php foreach ($citas as $cita): ?>
                                            <option value="<?php echo $cita['id']; ?>"
                                                    <?php echo ($recordatorio && $recordatorio['cita_id'] == $cita['id']) ? 'selected' : ''; ?>>
                                                <?php echo date('d/m/Y H:i', strtotime($cita['fecha_hora'])); ?> - 
                                                <?php echo htmlspecialchars($cita['mascota']); ?> 
                                                (<?php echo htmlspecialchars($cita['dueno']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="consulta_id">Enlazar a Consulta</label>
                                    <select name="consulta_id" id="consulta_id">
                                        <option value="">Sin consulta...</option>
                                        <?php foreach ($consultas as $consulta): ?>
                                            <option value="<?php echo $consulta['id']; ?>"
                                                    <?php echo ($recordatorio && $recordatorio['consulta_id'] == $consulta['id']) ? 'selected' : ''; ?>>
                                                <?php echo date('d/m/Y', strtotime($consulta['fecha_consulta'])); ?> - 
                                                <?php echo htmlspecialchars($consulta['mascota']); ?> 
                                                (<?php echo substr(htmlspecialchars($consulta['diagnostico_medico']), 0, 30); ?>...)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Notas -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">📌</span>
                            Notas Adicionales
                        </h3>
                        
                        <div class="form-group-custom">
                            <label for="notas">Notas Internas (Opcional)</label>
                            <textarea name="notas" id="notas" rows="3" 
                                      placeholder="Notas adicionales para uso interno..."><?php echo $recordatorio ? htmlspecialchars($recordatorio['notas']) : ''; ?></textarea>
                        </div>
                    </div>

                    <!-- Botones de acción -->
                    <div class="form-actions">
                        <a href="recordatorios.php" class="btn-cancel">
                            Cancelar
                        </a>
                        <button type="submit" class="btn-submit">
                            <span><?php echo $recordatorio ? '💾' : '➕'; ?></span> 
                            <?php echo $recordatorio ? 'Guardar Cambios' : 'Crear Recordatorio'; ?>
                        </button>
                    </div>
                </form>
                
                <?php if ($recordatorio): ?>
                <hr style="border-color: #333; margin: 30px 0;">
                <div style="text-align: center;">
                    <form method="POST" action="recordatorios_process.php" 
                          onsubmit="return confirm('¿Estás seguro de eliminar este recordatorio?');">
                        <input type="hidden" name="action" value="eliminar">
                        <input type="hidden" name="recordatorio_id" value="<?php echo $recordatorio['id']; ?>">
                        <button type="submit" class="btn-cancel" style="background: #dc3545;">
                            🗑️ Eliminar Recordatorio
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
