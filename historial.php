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
    
    // Obtener todas las consultas del usuario con datos de mascota
    $stmt = $conn->prepare("
        SELECT 
            c.*,
            m.nombre as mascota_nombre,
            m.especie,
            m.raza,
            m.foto as mascota_foto,
            u.username as medico_nombre
        FROM consultas_ia c
        LEFT JOIN mascotas m ON c.mascota_id = m.id
        LEFT JOIN usuarios u ON c.modificado_por = u.id
        WHERE c.usuario_id = :user_id
        ORDER BY c.fecha_consulta DESC
    ");
    $stmt->execute([':user_id' => $_SESSION['user_id']]);
    $consultas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener estadísticas
    $stmt_stats = $conn->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
            SUM(CASE WHEN estado = 'en_proceso' THEN 1 ELSE 0 END) as en_proceso,
            SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as completadas,
            SUM(CASE WHEN estado = 'seguimiento' THEN 1 ELSE 0 END) as seguimiento
        FROM consultas_ia
        WHERE usuario_id = :user_id
    ");
    $stmt_stats->execute([':user_id' => $_SESSION['user_id']]);
    $stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Error al cargar el historial: " . $e->getMessage();
}

include 'includes/header.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Consultas - MISKY</title>
    <link rel="stylesheet" href="css/historial.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="historial-container">
        <div class="page-header">
            <h1>📋 Historial de Consultas Médicas</h1>
            <p>Revisa todas las consultas y diagnósticos de tus mascotas</p>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                echo htmlspecialchars($_SESSION['success']); 
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stats['total'] ?? 0; ?></div>
                    <div class="stat-label">Total Consultas</div>
                </div>
            </div>
            <div class="stat-card pendiente">
                <div class="stat-icon">⏳</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stats['pendientes'] ?? 0; ?></div>
                    <div class="stat-label">Pendientes</div>
                </div>
            </div>
            <div class="stat-card proceso">
                <div class="stat-icon">🔄</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stats['en_proceso'] ?? 0; ?></div>
                    <div class="stat-label">En Proceso</div>
                </div>
            </div>
            <div class="stat-card completada">
                <div class="stat-icon">✅</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stats['completadas'] ?? 0; ?></div>
                    <div class="stat-label">Completadas</div>
                </div>
            </div>
        </div>

        <!-- Lista de consultas -->
        <?php if(empty($consultas)): ?>
            <div class="empty-state">
                <div class="empty-icon">🏥</div>
                <h3>No hay consultas registradas</h3>
                <p>Cuando un médico veterinario registre consultas para tus mascotas, aparecerán aquí.</p>
            </div>
        <?php else: ?>
            <div class="consultas-list">
                <?php foreach($consultas as $consulta): ?>
                    <div class="consulta-card" data-estado="<?php echo htmlspecialchars($consulta['estado']); ?>">
                        <div class="consulta-header">
                            <div class="mascota-info">
                                <?php if($consulta['mascota_foto']): ?>
                                    <img src="<?php echo htmlspecialchars($consulta['mascota_foto']); ?>" alt="<?php echo htmlspecialchars($consulta['mascota_nombre']); ?>" class="mascota-avatar">
                                <?php else: ?>
                                    <div class="mascota-avatar-placeholder">🐾</div>
                                <?php endif; ?>
                                <div>
                                    <h3><?php echo htmlspecialchars($consulta['mascota_nombre'] ?? 'Mascota no especificada'); ?></h3>
                                    <p><?php echo htmlspecialchars($consulta['especie']); ?> <?php echo $consulta['raza'] ? '- ' . htmlspecialchars($consulta['raza']) : ''; ?></p>
                                </div>
                            </div>
                            <div class="consulta-meta">
                                <span class="badge badge-<?php echo htmlspecialchars($consulta['estado']); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $consulta['estado'])); ?>
                                </span>
                                <?php if($consulta['prioridad']): ?>
                                    <span class="badge badge-prioridad-<?php echo htmlspecialchars($consulta['prioridad']); ?>">
                                        <?php echo ucfirst($consulta['prioridad']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="consulta-body">
                            <div class="info-section">
                                <h4>📅 Fecha de Consulta</h4>
                                <p><?php echo date('d/m/Y H:i', strtotime($consulta['fecha_consulta'])); ?></p>
                            </div>

                            <div class="info-section">
                                <h4>🩺 Síntomas Reportados</h4>
                                <p><?php echo nl2br(htmlspecialchars($consulta['sintomas'])); ?></p>
                            </div>

                            <?php if($consulta['diagnostico_ia']): ?>
                                <div class="info-section ia-section">
                                    <h4>🤖 Diagnóstico Preliminar IA</h4>
                                    <p><?php echo nl2br(htmlspecialchars($consulta['diagnostico_ia'])); ?></p>
                                </div>
                            <?php endif; ?>

                            <?php if($consulta['diagnostico_medico']): ?>
                                <div class="info-section medico-section">
                                    <h4>👨‍⚕️ Diagnóstico Médico</h4>
                                    <p><?php echo nl2br(htmlspecialchars($consulta['diagnostico_medico'])); ?></p>
                                </div>
                            <?php endif; ?>

                            <?php if($consulta['tratamiento']): ?>
                                <div class="info-section">
                                    <h4>💊 Tratamiento Prescrito</h4>
                                    <p><?php echo nl2br(htmlspecialchars($consulta['tratamiento'])); ?></p>
                                </div>
                            <?php endif; ?>

                            <?php if($consulta['medicamentos']): ?>
                                <div class="info-section">
                                    <h4>💉 Medicamentos</h4>
                                    <p><?php echo nl2br(htmlspecialchars($consulta['medicamentos'])); ?></p>
                                </div>
                            <?php endif; ?>

                            <?php if($consulta['recomendaciones']): ?>
                                <div class="info-section">
                                    <h4>📝 Recomendaciones</h4>
                                    <p><?php echo nl2br(htmlspecialchars($consulta['recomendaciones'])); ?></p>
                                </div>
                            <?php endif; ?>

                            <?php if($consulta['proximo_control']): ?>
                                <div class="info-section control-section">
                                    <h4>📆 Próximo Control</h4>
                                    <p><?php echo date('d/m/Y', strtotime($consulta['proximo_control'])); ?></p>
                                </div>
                            <?php endif; ?>

                            <?php if($consulta['medico_nombre']): ?>
                                <div class="info-section">
                                    <h4>👨‍⚕️ Atendido por</h4>
                                    <p>Dr/a. <?php echo htmlspecialchars($consulta['medico_nombre']); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="consulta-footer">
                            <small>Última actualización: <?php echo $consulta['fecha_modificacion'] ? date('d/m/Y H:i', strtotime($consulta['fecha_modificacion'])) : date('d/m/Y H:i', strtotime($consulta['fecha_consulta'])); ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

<?php include 'includes/footer.php'; ?>
</body>
</html>
