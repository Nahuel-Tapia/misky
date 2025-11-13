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

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Filtros
    $filtro_estado = $_GET['estado'] ?? '';
    $filtro_prioridad = $_GET['prioridad'] ?? '';
    $filtro_busqueda = $_GET['busqueda'] ?? '';
    
    // Construir consulta con filtros
    $sql = "
        SELECT 
            c.*,
            m.nombre as mascota_nombre,
            m.especie,
            m.raza,
            m.foto as mascota_foto,
            u.username as propietario,
            u.email as propietario_email,
            med.username as medico_nombre
        FROM consultas_ia c
        LEFT JOIN mascotas m ON c.mascota_id = m.id
        LEFT JOIN usuarios u ON c.usuario_id = u.id
        LEFT JOIN usuarios med ON c.modificado_por = med.id
        WHERE 1=1
    ";
    
    $params = [];
    
    if ($filtro_estado) {
        $sql .= " AND c.estado = :estado";
        $params[':estado'] = $filtro_estado;
    }
    
    if ($filtro_prioridad) {
        $sql .= " AND c.prioridad = :prioridad";
        $params[':prioridad'] = $filtro_prioridad;
    }
    
    if ($filtro_busqueda) {
        $sql .= " AND (m.nombre LIKE :busqueda OR u.username LIKE :busqueda2 OR c.sintomas LIKE :busqueda3)";
        $params[':busqueda'] = '%' . $filtro_busqueda . '%';
        $params[':busqueda2'] = '%' . $filtro_busqueda . '%';
        $params[':busqueda3'] = '%' . $filtro_busqueda . '%';
    }
    
    $sql .= " ORDER BY 
        CASE c.prioridad 
            WHEN 'urgente' THEN 1 
            WHEN 'alta' THEN 2 
            WHEN 'media' THEN 3 
            WHEN 'baja' THEN 4 
        END,
        c.fecha_consulta DESC
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $consultas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener estadísticas generales
    $stmt_stats = $conn->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
            SUM(CASE WHEN estado = 'en_proceso' THEN 1 ELSE 0 END) as en_proceso,
            SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as completadas,
            SUM(CASE WHEN prioridad = 'urgente' THEN 1 ELSE 0 END) as urgentes
        FROM consultas_ia
    ");
    $stmt_stats->execute();
    $stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Error al cargar las consultas: " . $e->getMessage();
}

include 'includes/header.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Consultas - MISKY</title>
    <link rel="stylesheet" href="css/historial.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="historial-container">
        <div class="page-header medico-header">
            <div>
                <h1>👨‍⚕️ Gestión de Consultas Médicas</h1>
                <p>Panel de control para médicos veterinarios</p>
            </div>
            <a href="gestionar_consulta.php" class="btn-primary">➕ Nueva Consulta</a>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                echo htmlspecialchars($_SESSION['success']); 
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?php 
                echo htmlspecialchars($_SESSION['error']); 
                unset($_SESSION['error']);
                ?>
            </div>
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
            <div class="stat-card urgente">
                <div class="stat-icon">🚨</div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stats['urgentes'] ?? 0; ?></div>
                    <div class="stat-label">Urgentes</div>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filters-section">
            <form method="GET" class="filters-form">
                <div class="filter-group">
                    <label>🔍 Buscar</label>
                    <input type="text" name="busqueda" placeholder="Mascota, propietario, síntomas..." value="<?php echo htmlspecialchars($filtro_busqueda); ?>">
                </div>
                <div class="filter-group">
                    <label>📊 Estado</label>
                    <select name="estado">
                        <option value="">Todos</option>
                        <option value="pendiente" <?php echo $filtro_estado == 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                        <option value="en_proceso" <?php echo $filtro_estado == 'en_proceso' ? 'selected' : ''; ?>>En Proceso</option>
                        <option value="completada" <?php echo $filtro_estado == 'completada' ? 'selected' : ''; ?>>Completada</option>
                        <option value="seguimiento" <?php echo $filtro_estado == 'seguimiento' ? 'selected' : ''; ?>>Seguimiento</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>⚠️ Prioridad</label>
                    <select name="prioridad">
                        <option value="">Todas</option>
                        <option value="urgente" <?php echo $filtro_prioridad == 'urgente' ? 'selected' : ''; ?>>Urgente</option>
                        <option value="alta" <?php echo $filtro_prioridad == 'alta' ? 'selected' : ''; ?>>Alta</option>
                        <option value="media" <?php echo $filtro_prioridad == 'media' ? 'selected' : ''; ?>>Media</option>
                        <option value="baja" <?php echo $filtro_prioridad == 'baja' ? 'selected' : ''; ?>>Baja</option>
                    </select>
                </div>
                <button type="submit" class="btn-filter">Filtrar</button>
                <a href="consultas_medicas.php" class="btn-clear">Limpiar</a>
            </form>
        </div>

        <!-- Lista de consultas -->
        <?php if(empty($consultas)): ?>
            <div class="empty-state">
                <div class="empty-icon">🏥</div>
                <h3>No se encontraron consultas</h3>
                <p>Crea una nueva consulta o ajusta los filtros de búsqueda.</p>
            </div>
        <?php else: ?>
            <div class="consultas-list">
                <?php foreach($consultas as $consulta): ?>
                    <div class="consulta-card medico-view" data-estado="<?php echo htmlspecialchars($consulta['estado']); ?>">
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
                                    <small>👤 Propietario: <?php echo htmlspecialchars($consulta['propietario']); ?></small>
                                </div>
                            </div>
                            <div class="consulta-meta">
                                <span class="badge badge-<?php echo htmlspecialchars($consulta['estado']); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $consulta['estado'])); ?>
                                </span>
                                <span class="badge badge-prioridad-<?php echo htmlspecialchars($consulta['prioridad']); ?>">
                                    <?php echo ucfirst($consulta['prioridad']); ?>
                                </span>
                                <a href="gestionar_consulta.php?id=<?php echo $consulta['id']; ?>" class="btn-edit">✏️ Editar</a>
                                <button onclick="confirmarEliminarConsulta(<?php echo $consulta['id']; ?>, '<?php echo htmlspecialchars($consulta['mascota_nombre'], ENT_QUOTES); ?>')" class="btn-delete" style="background: #ff6b6b; color: white; border: none; padding: 8px 15px; border-radius: 8px; cursor: pointer; margin-left: 8px;">
                                    🗑️ Eliminar
                                </button>
                            </div>
                        </div>

                        <div class="consulta-body-compact">
                            <div class="compact-row">
                                <strong>📅 Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($consulta['fecha_consulta'])); ?>
                            </div>
                            <div class="compact-row">
                                <strong>🩺 Síntomas:</strong> <?php echo htmlspecialchars(substr($consulta['sintomas'], 0, 150)) . (strlen($consulta['sintomas']) > 150 ? '...' : ''); ?>
                            </div>
                            <?php if($consulta['diagnostico_medico']): ?>
                                <div class="compact-row">
                                    <strong>👨‍⚕️ Diagnóstico:</strong> <?php echo htmlspecialchars(substr($consulta['diagnostico_medico'], 0, 150)) . (strlen($consulta['diagnostico_medico']) > 150 ? '...' : ''); ?>
                                </div>
                            <?php endif; ?>
                            <?php if($consulta['proximo_control']): ?>
                                <div class="compact-row control-highlight">
                                    <strong>📆 Próximo Control:</strong> <?php echo date('d/m/Y', strtotime($consulta['proximo_control'])); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

<!-- Modal de confirmación de eliminación -->
<div class="modal fade" id="modalEliminarConsulta" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 15px; border: 3px solid #ff6b6b;">
            <div class="modal-header" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%); color: white; border-radius: 12px 12px 0 0;">
                <h5 class="modal-title">
                    <span style="font-size: 1.5rem;">⚠️</span>
                    Confirmar Eliminación de Consulta
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: white;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="padding: 30px;">
                <p style="font-size: 1.1rem; margin-bottom: 15px;">
                    ¿Estás seguro de que deseas eliminar la consulta de <strong id="consultaMascotaNombre"></strong>?
                </p>
                <p style="color: #666;">
                    Esta acción no se puede deshacer. Se eliminará todo el historial médico de esta consulta.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <form id="formEliminarConsulta" action="consulta_process.php" method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="eliminar">
                    <input type="hidden" name="id" id="consultaIdEliminar">
                    <button type="submit" class="btn btn-danger">
                        🗑️ Eliminar Definitivamente
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmarEliminarConsulta(id, mascotaNombre) {
    document.getElementById('consultaIdEliminar').value = id;
    document.getElementById('consultaMascotaNombre').textContent = mascotaNombre;
    $('#modalEliminarConsulta').modal('show');
}
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>
