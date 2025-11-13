<?php
session_start();

// Verificar sesión
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

require_once 'includes/permisos.php';

// Conexión a la base de datos
$conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Filtros
$filtro_tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
$filtro_estado = isset($_GET['estado']) ? $_GET['estado'] : '';
$filtro_prioridad = isset($_GET['prioridad']) ? $_GET['prioridad'] : '';

// Construir consulta con filtros
$where_conditions = ["r.usuario_id = :user_id"];
$params = [':user_id' => $_SESSION['user_id']];

if ($filtro_tipo) {
    $where_conditions[] = "r.tipo = :tipo";
    $params[':tipo'] = $filtro_tipo;
}

if ($filtro_estado) {
    $where_conditions[] = "r.estado = :estado";
    $params[':estado'] = $filtro_estado;
}

if ($filtro_prioridad) {
    $where_conditions[] = "r.prioridad = :prioridad";
    $params[':prioridad'] = $filtro_prioridad;
}

$where_sql = implode(' AND ', $where_conditions);

// Obtener recordatorios del usuario
$sql = "
    SELECT 
        r.*,
        m.nombre as mascota_nombre,
        m.especie,
        c.fecha_hora as cita_fecha,
        c.tipo_cita,
        cons.diagnostico_medico
    FROM recordatorios r
    LEFT JOIN mascotas m ON r.mascota_id = m.id
    LEFT JOIN citas c ON r.cita_id = c.id
    LEFT JOIN consultas_ia cons ON r.consulta_id = cons.id
    WHERE $where_sql
    ORDER BY r.fecha_recordatorio ASC
";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$recordatorios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas
$stmt_stats = $conn->prepare("
    SELECT 
        estado,
        COUNT(*) as total
    FROM recordatorios
    WHERE usuario_id = :user_id
    GROUP BY estado
");
$stmt_stats->execute([':user_id' => $_SESSION['user_id']]);
$stats = $stmt_stats->fetchAll(PDO::FETCH_KEY_PAIR);

// Contar pendientes por prioridad
$stmt_prioridad = $conn->prepare("
    SELECT 
        prioridad,
        COUNT(*) as total
    FROM recordatorios
    WHERE usuario_id = :user_id AND estado = 'pendiente'
    GROUP BY prioridad
");
$stmt_prioridad->execute([':user_id' => $_SESSION['user_id']]);
$prioridad_stats = $stmt_prioridad->fetchAll(PDO::FETCH_KEY_PAIR);

include("includes/header.php");
?>

<link rel="stylesheet" href="css/mascotas.css">

<style>
.recordatorio-card {
    background: linear-gradient(135deg, #2d2d2d 0%, #1a1a1a 100%);
    border: 1px solid #333;
    border-left: 4px solid #4ec9b0;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 15px;
    transition: all 0.3s ease;
    position: relative;
}

.recordatorio-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(78, 201, 176, 0.2);
}

.recordatorio-card.urgente {
    border-left-color: #dc3545;
    background: linear-gradient(135deg, #3d2d2d 0%, #2a1a1a 100%);
}

.recordatorio-card.alta {
    border-left-color: #ff9800;
}

.recordatorio-card.baja {
    border-left-color: #6c757d;
}

.recordatorio-card.completado {
    opacity: 0.6;
    border-left-color: #28a745;
}

.recordatorio-card.cancelado {
    opacity: 0.5;
    border-left-color: #6c757d;
}

.badge-prioridad {
    position: absolute;
    top: 15px;
    right: 15px;
    padding: 5px 12px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: bold;
    text-transform: uppercase;
}

.prioridad-urgente { background: #dc3545; color: #fff; }
.prioridad-alta { background: #ff9800; color: #fff; }
.prioridad-media { background: #4ec9b0; color: #fff; }
.prioridad-baja { background: #6c757d; color: #fff; }

.recordatorio-header {
    display: flex;
    align-items: start;
    gap: 15px;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid #333;
}

.recordatorio-icon {
    font-size: 48px;
    line-height: 1;
}

.recordatorio-info h3 {
    color: #4ec9b0;
    margin: 0 0 8px 0;
    font-size: 20px;
}

.recordatorio-fecha {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #888;
    font-size: 14px;
}

.fecha-badge {
    background: #333;
    padding: 4px 10px;
    border-radius: 5px;
    font-weight: bold;
}

.recordatorio-body p {
    color: #ddd;
    margin: 0 0 15px 0;
    line-height: 1.6;
}

.recordatorio-meta {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 10px;
    background: #252525;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
}

.meta-item strong {
    color: #888;
    font-size: 12px;
}

.meta-item span {
    color: #fff;
    font-size: 13px;
}

.recordatorio-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

.btn-recordatorio {
    padding: 8px 16px;
    border-radius: 6px;
    border: none;
    font-size: 13px;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
    display: inline-block;
}

.btn-marcar-visto {
    background: #4ec9b0;
    color: #fff;
}

.btn-marcar-visto:hover {
    background: #3da892;
}

.btn-completar {
    background: #28a745;
    color: #fff;
}

.btn-completar:hover {
    background: #218838;
}

.btn-ver-link {
    background: #6c757d;
    color: #fff;
}

.btn-ver-link:hover {
    background: #5a6268;
    color: #fff;
}

.estado-badge {
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: bold;
    text-transform: uppercase;
}

.estado-pendiente { background: #ffc107; color: #000; }
.estado-visto { background: #17a2b8; color: #fff; }
.estado-completado { background: #28a745; color: #fff; }
.estado-cancelado { background: #6c757d; color: #fff; }
.estado-enviado { background: #4ec9b0; color: #fff; }

.filters-recordatorios {
    background: #2d2d2d;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 25px;
}
</style>

<div class="container-fluid py-5">
    <div class="row justify-content-center">
        <div class="col-xl-10">
            
            <!-- Encabezado -->
            <div class="page-header text-center mb-4">
                <h1 class="page-title">
                    <span class="icon">🔔</span>
                    Mis Recordatorios
                </h1>
                <p class="page-subtitle">Gestiona tus recordatorios y notificaciones</p>
            </div>

            <!-- Estadísticas -->
            <div class="stats-grid" style="margin-bottom: 25px;">
                <div class="stat-card">
                    <h4>Total</h4>
                    <div class="number"><?php echo array_sum($stats); ?></div>
                </div>
                <div class="stat-card">
                    <h4>Pendientes</h4>
                    <div class="number" style="color: #ffc107;"><?php echo $stats['pendiente'] ?? 0; ?></div>
                </div>
                <div class="stat-card">
                    <h4>Urgentes</h4>
                    <div class="number" style="color: #dc3545;"><?php echo $prioridad_stats['urgente'] ?? 0; ?></div>
                </div>
                <div class="stat-card">
                    <h4>Completados</h4>
                    <div class="number" style="color: #28a745;"><?php echo $stats['completado'] ?? 0; ?></div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="filters-recordatorios">
                <form method="GET" action="">
                    <div class="filter-row" style="display: flex; gap: 15px; flex-wrap: wrap;">
                        <div class="filter-group" style="flex: 1; min-width: 200px;">
                            <label>Tipo</label>
                            <select name="tipo" class="form-control" style="background: #1a1a1a; border: 1px solid #444; color: #fff;">
                                <option value="">Todos</option>
                                <option value="cita" <?php echo $filtro_tipo == 'cita' ? 'selected' : ''; ?>>📅 Cita</option>
                                <option value="vacuna" <?php echo $filtro_tipo == 'vacuna' ? 'selected' : ''; ?>>💉 Vacuna</option>
                                <option value="control" <?php echo $filtro_tipo == 'control' ? 'selected' : ''; ?>>📋 Control</option>
                                <option value="medicacion" <?php echo $filtro_tipo == 'medicacion' ? 'selected' : ''; ?>>💊 Medicación</option>
                                <option value="desparasitacion" <?php echo $filtro_tipo == 'desparasitacion' ? 'selected' : ''; ?>>🐛 Desparasitación</option>
                                <option value="otro" <?php echo $filtro_tipo == 'otro' ? 'selected' : ''; ?>>🔔 Otro</option>
                            </select>
                        </div>
                        <div class="filter-group" style="flex: 1; min-width: 200px;">
                            <label>Estado</label>
                            <select name="estado" class="form-control" style="background: #1a1a1a; border: 1px solid #444; color: #fff;">
                                <option value="">Todos</option>
                                <option value="pendiente" <?php echo $filtro_estado == 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                <option value="enviado" <?php echo $filtro_estado == 'enviado' ? 'selected' : ''; ?>>Enviado</option>
                                <option value="visto" <?php echo $filtro_estado == 'visto' ? 'selected' : ''; ?>>Visto</option>
                                <option value="completado" <?php echo $filtro_estado == 'completado' ? 'selected' : ''; ?>>Completado</option>
                                <option value="cancelado" <?php echo $filtro_estado == 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                            </select>
                        </div>
                        <div class="filter-group" style="flex: 1; min-width: 200px;">
                            <label>Prioridad</label>
                            <select name="prioridad" class="form-control" style="background: #1a1a1a; border: 1px solid #444; color: #fff;">
                                <option value="">Todas</option>
                                <option value="urgente" <?php echo $filtro_prioridad == 'urgente' ? 'selected' : ''; ?>>Urgente</option>
                                <option value="alta" <?php echo $filtro_prioridad == 'alta' ? 'selected' : ''; ?>>Alta</option>
                                <option value="media" <?php echo $filtro_prioridad == 'media' ? 'selected' : ''; ?>>Media</option>
                                <option value="baja" <?php echo $filtro_prioridad == 'baja' ? 'selected' : ''; ?>>Baja</option>
                            </select>
                        </div>
                        <button type="submit" class="btn-filter" style="align-self: flex-end;">Filtrar</button>
                        <?php if ($filtro_tipo || $filtro_estado || $filtro_prioridad): ?>
                            <a href="recordatorios.php" class="btn-filter" style="background: #6c757d; align-self: flex-end;">Limpiar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Lista de recordatorios -->
            <?php if (empty($recordatorios)): ?>
                <div class="empty-state">
                    <div class="icon">🔔</div>
                    <h3>No tienes recordatorios<?php echo ($filtro_tipo || $filtro_estado || $filtro_prioridad) ? ' con estos filtros' : ''; ?></h3>
                    <p>Tus recordatorios aparecerán aquí</p>
                </div>
            <?php else: ?>
                <?php foreach ($recordatorios as $rec): 
                    $tipo_icons = [
                        'cita' => '📅',
                        'vacuna' => '💉',
                        'control' => '📋',
                        'medicacion' => '💊',
                        'desparasitacion' => '🐛',
                        'otro' => '🔔'
                    ];
                    
                    $fecha_recordatorio = strtotime($rec['fecha_recordatorio']);
                    $ahora = time();
                    $dias_restantes = floor(($fecha_recordatorio - $ahora) / (60 * 60 * 24));
                ?>
                    <div class="recordatorio-card <?php echo $rec['prioridad']; ?> <?php echo $rec['estado']; ?>">
                        <span class="badge-prioridad prioridad-<?php echo $rec['prioridad']; ?>">
                            <?php echo $rec['prioridad']; ?>
                        </span>
                        
                        <div class="recordatorio-header">
                            <div class="recordatorio-icon">
                                <?php echo $tipo_icons[$rec['tipo']]; ?>
                            </div>
                            <div class="recordatorio-info" style="flex: 1;">
                                <h3><?php echo htmlspecialchars($rec['titulo']); ?></h3>
                                <div class="recordatorio-fecha">
                                    <span class="fecha-badge">
                                        <?php 
                                        if ($dias_restantes < 0) {
                                            echo "Hace " . abs($dias_restantes) . " día" . (abs($dias_restantes) != 1 ? 's' : '');
                                        } elseif ($dias_restantes == 0) {
                                            echo "Hoy";
                                        } elseif ($dias_restantes == 1) {
                                            echo "Mañana";
                                        } else {
                                            echo "En $dias_restantes días";
                                        }
                                        ?>
                                    </span>
                                    <span><?php echo date('d/m/Y H:i', $fecha_recordatorio); ?></span>
                                    <span class="estado-badge estado-<?php echo $rec['estado']; ?>">
                                        <?php echo $rec['estado']; ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="recordatorio-body">
                            <p><?php echo nl2br(htmlspecialchars($rec['descripcion'])); ?></p>
                        </div>

                        <div class="recordatorio-meta">
                            <?php if ($rec['mascota_nombre']): ?>
                                <div class="meta-item">
                                    <strong>🐾 Mascota:</strong>
                                    <span><?php echo htmlspecialchars($rec['mascota_nombre']); ?> (<?php echo htmlspecialchars($rec['especie']); ?>)</span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($rec['repetir'] != 'no_repetir'): ?>
                                <div class="meta-item">
                                    <strong>🔄 Repetir:</strong>
                                    <span><?php echo str_replace('_', ' ', $rec['repetir']); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($rec['cita_fecha']): ?>
                                <div class="meta-item">
                                    <strong>📅 Cita:</strong>
                                    <span><?php echo date('d/m/Y H:i', strtotime($rec['cita_fecha'])); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($rec['notas']): ?>
                            <div style="background: #252525; padding: 10px; border-radius: 6px; margin-bottom: 15px; border-left: 3px solid #888;">
                                <strong style="color: #888; font-size: 12px;">NOTAS:</strong>
                                <p style="color: #ddd; margin: 5px 0 0 0; font-size: 13px;"><?php echo nl2br(htmlspecialchars($rec['notas'])); ?></p>
                            </div>
                        <?php endif; ?>

                        <div class="recordatorio-actions">
                            <?php if ($rec['estado'] == 'pendiente' || $rec['estado'] == 'enviado'): ?>
                                <form method="POST" action="recordatorios_process.php" style="display: inline;">
                                    <input type="hidden" name="action" value="marcar_visto">
                                    <input type="hidden" name="recordatorio_id" value="<?php echo $rec['id']; ?>">
                                    <button type="submit" class="btn-recordatorio btn-marcar-visto">👁️ Marcar Visto</button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if ($rec['estado'] != 'completado'): ?>
                                <form method="POST" action="recordatorios_process.php" style="display: inline;">
                                    <input type="hidden" name="action" value="completar">
                                    <input type="hidden" name="recordatorio_id" value="<?php echo $rec['id']; ?>">
                                    <button type="submit" class="btn-recordatorio btn-completar">✓ Completar</button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if ($rec['cita_id']): ?>
                                <a href="mis_citas.php" class="btn-recordatorio btn-ver-link">📅 Ver Cita</a>
                            <?php endif; ?>
                            
                            <?php if ($rec['consulta_id']): ?>
                                <a href="historial.php" class="btn-recordatorio btn-ver-link">📋 Ver Consulta</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
