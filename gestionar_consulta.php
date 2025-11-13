<?php 
session_start();
require_once 'includes/permisos.php';

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Verificar si el usuario es médico o admin usando el sistema de roles
if (!esVeterinario() && !esAdmin()) {
    $_SESSION['error'] = "No tienes permisos para acceder a esta sección";
    header("Location: historial.php");
    exit();
}

// Conexión a la base de datos
$host = "localhost";
$dbname = "misky_vet";
$username = "root";
$password = "";

$conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Modo de edición
$edit_mode = isset($_GET['id']) && !empty($_GET['id']);
$consulta_data = null;
$cita_id = isset($_GET['cita_id']) ? $_GET['cita_id'] : null;
$cita_data = null;

// Si viene desde una cita, cargar datos
if ($cita_id) {
    $stmt_cita = $conn->prepare("
        SELECT c.*, m.id as mascota_id, m.nombre as mascota_nombre, m.usuario_id
        FROM citas c
        JOIN mascotas m ON c.mascota_id = m.id
        WHERE c.id = :cita_id
    ");
    $stmt_cita->execute([':cita_id' => $cita_id]);
    $cita_data = $stmt_cita->fetch(PDO::FETCH_ASSOC);
}

if ($edit_mode) {
    $stmt = $conn->prepare("SELECT * FROM consultas_ia WHERE id = :id");
    $stmt->execute([':id' => $_GET['id']]);
    $consulta_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$consulta_data) {
        $_SESSION['error'] = "Consulta no encontrada";
        header("Location: consultas_medicas.php");
        exit();
    }
}

// Obtener todos los usuarios para seleccionar propietario
$stmt_usuarios = $conn->prepare("
    SELECT u.id, u.username, u.email 
    FROM usuarios u 
    LEFT JOIN roles r ON u.rol_id = r.id 
    WHERE r.nombre = 'usuario' OR u.rol_id IS NULL
    ORDER BY u.username
");
$stmt_usuarios->execute();
$usuarios = $stmt_usuarios->fetchAll(PDO::FETCH_ASSOC);

// Obtener mascotas (filtradas por usuario si está en modo edición)
if ($edit_mode && $consulta_data['usuario_id']) {
    $stmt_mascotas = $conn->prepare("SELECT id, nombre, especie, raza FROM mascotas WHERE usuario_id = :user_id ORDER BY nombre");
    $stmt_mascotas->execute([':user_id' => $consulta_data['usuario_id']]);
} else {
    $stmt_mascotas = $conn->prepare("SELECT m.id, m.nombre, m.especie, m.raza, u.username FROM mascotas m JOIN usuarios u ON m.usuario_id = u.id ORDER BY u.username, m.nombre");
    $stmt_mascotas->execute();
}
$mascotas = $stmt_mascotas->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_mode ? 'Editar' : 'Nueva'; ?> Consulta - MISKY</title>
    <link rel="stylesheet" href="css/historial.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="form-container">
        <div class="page-header">
            <h1><?php echo $edit_mode ? '✏️ Editar' : '➕ Nueva'; ?> Consulta Médica</h1>
            <p>Completa todos los campos necesarios para registrar la consulta</p>
        </div>

        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?php 
                echo htmlspecialchars($_SESSION['error']); 
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <form action="consulta_process.php" method="POST" class="consulta-form">
            <?php if($edit_mode): ?>
                <input type="hidden" name="consulta_id" value="<?php echo $consulta_data['id']; ?>">
            <?php endif; ?>
            
            <?php if($cita_id): ?>
                <input type="hidden" name="cita_id" value="<?php echo $cita_id; ?>">
                <div class="alert alert-info" style="background: #e7f3ff; color: #2d2d2d; padding: 15px; margin-bottom: 20px; border-left: 4px solid #4ec9b0; border-radius: 6px;">
                    <strong>📅 Creando consulta desde cita programada</strong><br>
                    Al guardar, la cita se marcará como completada automáticamente.
                </div>
            <?php endif; ?>

            <!-- Sección 1: Información del Paciente -->
            <div class="form-section">
                <h3>🐾 Información del Paciente</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="usuario_id">Propietario *</label>
                        <select name="usuario_id" id="usuario_id" required <?php echo ($edit_mode || $cita_data) ? 'disabled' : ''; ?>>
                            <option value="">Seleccionar propietario...</option>
                            <?php foreach($usuarios as $usuario): ?>
                                <option value="<?php echo $usuario['id']; ?>" 
                                    <?php 
                                    if ($edit_mode && $consulta_data['usuario_id'] == $usuario['id']) echo 'selected';
                                    if ($cita_data && $cita_data['usuario_id'] == $usuario['id']) echo 'selected';
                                    ?>>
                                    <?php echo htmlspecialchars($usuario['username']); ?> (<?php echo htmlspecialchars($usuario['email']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if($edit_mode || $cita_data): ?>
                            <input type="hidden" name="usuario_id" value="<?php echo $edit_mode ? $consulta_data['usuario_id'] : $cita_data['usuario_id']; ?>">
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="mascota_id">Mascota *</label>
                        <select name="mascota_id" id="mascota_id" required>
                            <option value="">Seleccionar mascota...</option>
                            <?php foreach($mascotas as $mascota): ?>
                                <option value="<?php echo $mascota['id']; ?>"
                                    data-usuario="<?php echo isset($mascota['username']) ? $mascota['id'] : ''; ?>"
                                    <?php 
                                    if ($edit_mode && $consulta_data['mascota_id'] == $mascota['id']) echo 'selected';
                                    if ($cita_data && $cita_data['mascota_id'] == $mascota['id']) echo 'selected';
                                    ?>>
                                    <?php echo htmlspecialchars($mascota['nombre']); ?> 
                                    (<?php echo htmlspecialchars($mascota['especie']); ?>)
                                    <?php echo isset($mascota['username']) ? ' - ' . htmlspecialchars($mascota['username']) : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="prioridad">Prioridad *</label>
                        <select name="prioridad" id="prioridad" required>
                            <option value="baja" <?php echo ($edit_mode && $consulta_data['prioridad'] == 'baja') ? 'selected' : ''; ?>>Baja</option>
                            <option value="media" <?php echo (!$edit_mode || $consulta_data['prioridad'] == 'media') ? 'selected' : ''; ?>>Media</option>
                            <option value="alta" <?php echo ($edit_mode && $consulta_data['prioridad'] == 'alta') ? 'selected' : ''; ?>>Alta</option>
                            <option value="urgente" <?php echo ($edit_mode && $consulta_data['prioridad'] == 'urgente') ? 'selected' : ''; ?>>Urgente</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="estado">Estado *</label>
                        <select name="estado" id="estado" required>
                            <option value="pendiente" <?php echo (!$edit_mode || $consulta_data['estado'] == 'pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="en_proceso" <?php echo ($edit_mode && $consulta_data['estado'] == 'en_proceso') ? 'selected' : ''; ?>>En Proceso</option>
                            <option value="completada" <?php echo ($edit_mode && $consulta_data['estado'] == 'completada') ? 'selected' : ''; ?>>Completada</option>
                            <option value="seguimiento" <?php echo ($edit_mode && $consulta_data['estado'] == 'seguimiento') ? 'selected' : ''; ?>>Seguimiento</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Sección 2: Motivo de Consulta -->
            <div class="form-section">
                <h3>🩺 Motivo de Consulta</h3>
                
                <div class="form-group">
                    <label for="sintomas">Síntomas Reportados *</label>
                    <textarea name="sintomas" id="sintomas" rows="4" required placeholder="Describe los síntomas que presenta la mascota..."><?php echo $edit_mode ? htmlspecialchars($consulta_data['sintomas']) : ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label for="diagnostico_ia">Diagnóstico Preliminar IA</label>
                    <textarea name="diagnostico_ia" id="diagnostico_ia" rows="3" placeholder="Diagnóstico generado por la IA (opcional)..."><?php echo $edit_mode ? htmlspecialchars($consulta_data['diagnostico_ia']) : ''; ?></textarea>
                    <small>Este campo es generado automáticamente por la IA, pero puedes editarlo si es necesario.</small>
                </div>
            </div>

            <!-- Sección 3: Diagnóstico Médico -->
            <div class="form-section">
                <h3>👨‍⚕️ Diagnóstico Médico</h3>
                
                <div class="form-group">
                    <label for="diagnostico_medico">Diagnóstico del Veterinario *</label>
                    <textarea name="diagnostico_medico" id="diagnostico_medico" rows="4" required placeholder="Escribe tu diagnóstico profesional..."><?php echo $edit_mode ? htmlspecialchars($consulta_data['diagnostico_medico']) : ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label for="notas_medicas">Notas Médicas Adicionales</label>
                    <textarea name="notas_medicas" id="notas_medicas" rows="3" placeholder="Observaciones adicionales, historial relevante, etc..."><?php echo $edit_mode ? htmlspecialchars($consulta_data['notas_medicas']) : ''; ?></textarea>
                </div>
            </div>

            <!-- Sección 4: Tratamiento -->
            <div class="form-section">
                <h3>💊 Tratamiento</h3>
                
                <div class="form-group">
                    <label for="tratamiento">Tratamiento Prescrito *</label>
                    <textarea name="tratamiento" id="tratamiento" rows="4" required placeholder="Describe el tratamiento completo..."><?php echo $edit_mode ? htmlspecialchars($consulta_data['tratamiento']) : ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label for="medicamentos">Medicamentos</label>
                    <textarea name="medicamentos" id="medicamentos" rows="3" placeholder="Lista de medicamentos, dosis, frecuencia..."><?php echo $edit_mode ? htmlspecialchars($consulta_data['medicamentos']) : ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label for="recomendaciones">Recomendaciones al Propietario</label>
                    <textarea name="recomendaciones" id="recomendaciones" rows="3" placeholder="Cuidados en casa, alimentación, precauciones..."><?php echo $edit_mode ? htmlspecialchars($consulta_data['recomendaciones']) : ''; ?></textarea>
                </div>
            </div>

            <!-- Sección 5: Seguimiento -->
            <div class="form-section">
                <h3>📆 Seguimiento</h3>
                
                <div class="form-group">
                    <label for="proximo_control">Fecha del Próximo Control</label>
                    <input type="date" name="proximo_control" id="proximo_control" 
                        value="<?php echo $edit_mode && $consulta_data['proximo_control'] ? $consulta_data['proximo_control'] : ''; ?>"
                        min="<?php echo date('Y-m-d'); ?>">
                    <small>Déjalo vacío si no requiere seguimiento</small>
                </div>
            </div>

            <!-- Botones -->
            <div class="form-buttons">
                <button type="submit" class="btn-primary">
                    <?php echo $edit_mode ? '💾 Guardar Cambios' : '➕ Crear Consulta'; ?>
                </button>
                <a href="consultas_medicas.php" class="btn-secondary">❌ Cancelar</a>
            </div>
        </form>
    </div>

    <script>
        // Filtrar mascotas por propietario seleccionado
        document.getElementById('usuario_id').addEventListener('change', function() {
            const usuarioId = this.value;
            const mascotaSelect = document.getElementById('mascota_id');
            
            if (!usuarioId) {
                // Mostrar todas las mascotas si no hay propietario seleccionado
                Array.from(mascotaSelect.options).forEach(option => {
                    if (option.value) option.style.display = 'block';
                });
                return;
            }
            
            // Filtrar mascotas del propietario
            fetch(`get_mascotas.php?usuario_id=${usuarioId}`)
                .then(response => response.json())
                .then(data => {
                    mascotaSelect.innerHTML = '<option value="">Seleccionar mascota...</option>';
                    data.forEach(mascota => {
                        const option = document.createElement('option');
                        option.value = mascota.id;
                        option.textContent = `${mascota.nombre} (${mascota.especie})`;
                        mascotaSelect.appendChild(option);
                    });
                })
                .catch(error => console.error('Error al cargar mascotas:', error));
        });

        // Validación de fechas
        document.querySelector('.consulta-form').addEventListener('submit', function(e) {
            const proximoControl = document.getElementById('proximo_control').value;
            if (proximoControl) {
                const fechaControl = new Date(proximoControl);
                const hoy = new Date();
                hoy.setHours(0, 0, 0, 0);
                
                if (fechaControl < hoy) {
                    e.preventDefault();
                    alert('La fecha del próximo control no puede ser anterior a hoy');
                    return false;
                }
            }
        });
    </script>

<?php include 'includes/footer.php'; ?>
</body>
</html>
