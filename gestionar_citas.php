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

// Filtros
$filtro_estado = isset($_GET['estado']) ? $_GET['estado'] : '';
$filtro_fecha = isset($_GET['fecha']) ? $_GET['fecha'] : '';
$filtro_veterinario = isset($_GET['veterinario']) ? $_GET['veterinario'] : '';

// Construir consulta con filtros
$where_conditions = ["1=1"];
$params = [];

if ($filtro_estado) {
    $where_conditions[] = "c.estado = :estado";
    $params[':estado'] = $filtro_estado;
}

if ($filtro_fecha) {
    $where_conditions[] = "DATE(c.fecha_hora) = :fecha";
    $params[':fecha'] = $filtro_fecha;
}

if ($filtro_veterinario) {
    $where_conditions[] = "c.veterinario_id = :veterinario";
    $params[':veterinario'] = $filtro_veterinario;
}

$where_sql = implode(' AND ', $where_conditions);

// Obtener todas las citas
$sql = "
    SELECT 
        c.*,
        m.nombre as mascota_nombre,
        m.especie,
        m.foto as mascota_foto,
        u_owner.username as dueno_nombre,
        u_owner.email as dueno_email,
        u_vet.username as veterinario_nombre
    FROM citas c
    JOIN mascotas m ON c.mascota_id = m.id
    JOIN usuarios u_owner ON c.usuario_id = u_owner.id
    LEFT JOIN usuarios u_vet ON c.veterinario_id = u_vet.id
    WHERE $where_sql
    ORDER BY c.fecha_hora ASC
";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$citas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas
$stmt_stats = $conn->prepare("
    SELECT 
        estado,
        COUNT(*) as total
    FROM citas
    GROUP BY estado
");
$stmt_stats->execute();
$stats = $stmt_stats->fetchAll(PDO::FETCH_KEY_PAIR);

// Obtener veterinarios para filtro
$stmt_vets = $conn->prepare("
    SELECT u.id, u.username 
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
<link rel="stylesheet" href="css/historial.css">

<style>
.agenda-view {
    display: grid;
    gap: 20px;
}

.cita-item {
    background: linear-gradient(135deg, #2d2d2d 0%, #1a1a1a 100%);
    border: 1px solid #333;
    border-left: 4px solid #4ec9b0;
    border-radius: 8px;
    padding: 20px;
    transition: all 0.3s ease;
}

.cita-item:hover {
    transform: translateX(5px);
    box-shadow: 0 5px 15px rgba(78, 201, 176, 0.2);
}

.cita-item.urgente {
    border-left-color: #dc3545;
    background: linear-gradient(135deg, #3d2d2d 0%, #2a1a1a 100%);
}

.cita-item.hoy {
    border-left-color: #ffc107;
}

.cita-header-info {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid #333;
}

.cita-tiempo {
    display: flex;
    align-items: center;
    gap: 10px;
}

.hora-badge {
    background: #4ec9b0;
    color: #000;
    padding: 5px 15px;
    border-radius: 20px;
    font-weight: bold;
    font-size: 16px;
}

.fecha-info {
    color: #888;
    font-size: 14px;
}

.quick-actions {
    display: flex;
    gap: 5px;
}

.btn-quick {
    padding: 5px 10px;
    border-radius: 5px;
    border: none;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-confirmar {
    background: #28a745;
    color: #fff;
}

.btn-proceso {
    background: #17a2b8;
    color: #fff;
}

.btn-completar {
    background: #4ec9b0;
    color: #fff;
}

.cita-detalles-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}

.detalle-box {
    background: #252525;
    padding: 12px;
    border-radius: 6px;
}

.detalle-box strong {
    display: block;
    color: #4ec9b0;
    font-size: 11px;
    text-transform: uppercase;
    margin-bottom: 5px;
}

.detalle-box p {
    color: #fff;
    margin: 0;
    font-size: 14px;
}

.vet-asignar-box {
    background: #1a3d3d;
    border: 1px dashed #4ec9b0;
    padding: 15px;
    border-radius: 6px;
    margin-top: 10px;
}

.filters-advanced {
    background: #2d2d2d;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.filter-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    align-items: end;
}

.stats-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 15px;
    margin-bottom: 25px;
}
</style>

<div class="container-fluid py-5">
    <div class="row">
        <div class="col-12">
            
            <!-- Encabezado -->
            <div class="page-header text-center mb-4">
                <h1 class="page-title">
                    <span class="icon">📋</span>
                    Agenda de Citas
                </h1>
                <p class="page-subtitle">Gestión de citas veterinarias</p>
            </div>

            <!-- Estadísticas -->
            <div class="stats-row">
                <div class="stat-card">
                    <h4>Total</h4>
                    <div class="number"><?php echo array_sum($stats); ?></div>
                </div>
                <div class="stat-card">
                    <h4>Pendientes</h4>
                    <div class="number" style="color: #ffc107;"><?php echo $stats['pendiente'] ?? 0; ?></div>
                </div>
                <div class="stat-card">
                    <h4>Confirmadas</h4>
                    <div class="number" style="color: #4ec9b0;"><?php echo $stats['confirmada'] ?? 0; ?></div>
                </div>
                <div class="stat-card">
                    <h4>En Proceso</h4>
                    <div class="number" style="color: #17a2b8;"><?php echo $stats['en_proceso'] ?? 0; ?></div>
                </div>
                <div class="stat-card">
                    <h4>Hoy</h4>
                    <div class="number" style="color: #ffc107;">
                        <?php 
                        $hoy = array_filter($citas, function($c) {
                            return date('Y-m-d', strtotime($c['fecha_hora'])) == date('Y-m-d');
                        });
                        echo count($hoy);
                        ?>
                    </div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="filters-advanced">
                <form method="GET" action="">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <label>Fecha</label>
                            <input type="date" name="fecha" class="form-control" value="<?php echo $filtro_fecha; ?>"
                                   style="background: #1a1a1a; border: 1px solid #444; color: #fff;">
                        </div>
                        <div class="filter-group">
                            <label>Estado</label>
                            <select name="estado" class="form-control" style="background: #1a1a1a; border: 1px solid #444; color: #fff;">
                                <option value="">Todos</option>
                                <option value="pendiente" <?php echo $filtro_estado == 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                <option value="confirmada" <?php echo $filtro_estado == 'confirmada' ? 'selected' : ''; ?>>Confirmada</option>
                                <option value="en_proceso" <?php echo $filtro_estado == 'en_proceso' ? 'selected' : ''; ?>>En Proceso</option>
                                <option value="completada" <?php echo $filtro_estado == 'completada' ? 'selected' : ''; ?>>Completada</option>
                                <option value="cancelada" <?php echo $filtro_estado == 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Veterinario</label>
                            <select name="veterinario" class="form-control" style="background: #1a1a1a; border: 1px solid #444; color: #fff;">
                                <option value="">Todos</option>
                                <option value="sin_asignar" <?php echo $filtro_veterinario == 'sin_asignar' ? 'selected' : ''; ?>>Sin Asignar</option>
                                <?php foreach ($veterinarios as $vet): ?>
                                    <option value="<?php echo $vet['id']; ?>" <?php echo $filtro_veterinario == $vet['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($vet['username']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn-filter">Filtrar</button>
                        <?php if ($filtro_estado || $filtro_fecha || $filtro_veterinario): ?>
                            <a href="gestionar_citas.php" class="btn-filter" style="background: #6c757d;">Limpiar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Lista de citas -->
            <?php if (empty($citas)): ?>
                <div class="empty-state">
                    <div class="icon">📅</div>
                    <h3>No hay citas programadas</h3>
                    <p>Las citas solicitadas por los usuarios aparecerán aquí</p>
                </div>
            <?php else: ?>
                <div class="agenda-view">
                    <?php foreach ($citas as $cita): 
                        $es_hoy = date('Y-m-d', strtotime($cita['fecha_hora'])) == date('Y-m-d');
                        $es_urgente = $cita['tipo_cita'] == 'emergencia';
                        $clase_especial = $es_urgente ? 'urgente' : ($es_hoy ? 'hoy' : '');
                    ?>
                        <div class="cita-item <?php echo $clase_especial; ?>">
                            <div class="cita-header-info">
                                <div class="cita-tiempo">
                                    <span class="hora-badge">
                                        <?php echo date('H:i', strtotime($cita['fecha_hora'])); ?>
                                    </span>
                                    <div>
                                        <div class="fecha-info">
                                            <?php 
                                            $fecha = strtotime($cita['fecha_hora']);
                                            echo strftime('%A %d de %B, %Y', $fecha); 
                                            ?>
                                        </div>
                                        <span class="cita-estado estado-<?php echo $cita['estado']; ?>" style="font-size: 11px;">
                                            <?php echo str_replace('_', ' ', $cita['estado']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="quick-actions">
                                    <?php if ($cita['estado'] == 'pendiente'): ?>
                                        <form method="POST" action="citas_process.php" style="display: inline;">
                                            <input type="hidden" name="action" value="cambiar_estado">
                                            <input type="hidden" name="cita_id" value="<?php echo $cita['id']; ?>">
                                            <input type="hidden" name="nuevo_estado" value="confirmada">
                                            <button type="submit" class="btn-quick btn-confirmar">✓ Confirmar</button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <?php if ($cita['estado'] == 'confirmada'): ?>
                                        <form method="POST" action="citas_process.php" style="display: inline;">
                                            <input type="hidden" name="action" value="cambiar_estado">
                                            <input type="hidden" name="cita_id" value="<?php echo $cita['id']; ?>">
                                            <input type="hidden" name="nuevo_estado" value="en_proceso">
                                            <button type="submit" class="btn-quick btn-proceso">▶ Iniciar</button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <?php if ($cita['estado'] == 'en_proceso'): ?>
                                        <a href="gestionar_consulta.php?cita_id=<?php echo $cita['id']; ?>" class="btn-quick btn-completar">
                                            📋 Crear Consulta
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="cita-detalles-grid">
                                <div class="detalle-box">
                                    <strong>🐾 Mascota</strong>
                                    <p><?php echo htmlspecialchars($cita['mascota_nombre']); ?> (<?php echo htmlspecialchars($cita['especie']); ?>)</p>
                                </div>

                                <div class="detalle-box">
                                    <strong>👤 Dueño</strong>
                                    <p><?php echo htmlspecialchars($cita['dueno_nombre']); ?></p>
                                    <small style="color: #888; font-size: 11px;"><?php echo htmlspecialchars($cita['dueno_email']); ?></small>
                                </div>

                                <div class="detalle-box">
                                    <strong>🏥 Tipo</strong>
                                    <p><?php 
                                        $tipos = [
                                            'consulta' => 'Consulta General',
                                            'vacunacion' => 'Vacunación',
                                            'control' => 'Control de Rutina',
                                            'emergencia' => 'EMERGENCIA',
                                            'cirugia' => 'Cirugía',
                                            'estetica' => 'Estética',
                                            'otro' => 'Otro'
                                        ];
                                        echo $tipos[$cita['tipo_cita']];
                                    ?></p>
                                </div>

                                <div class="detalle-box">
                                    <strong>⏱️ Duración</strong>
                                    <p><?php echo $cita['duracion_minutos']; ?> minutos</p>
                                </div>
                            </div>

                            <div class="detalle-box" style="margin-top: 15px;">
                                <strong>📝 Motivo</strong>
                                <p><?php echo nl2br(htmlspecialchars($cita['motivo'])); ?></p>
                            </div>

                            <?php if ($cita['observaciones']): ?>
                            <div class="detalle-box" style="margin-top: 10px;">
                                <strong>💬 Observaciones</strong>
                                <p><?php echo nl2br(htmlspecialchars($cita['observaciones'])); ?></p>
                            </div>
                            <?php endif; ?>

                            <!-- Asignar veterinario si no tiene -->
                            <?php if (!$cita['veterinario_id'] && $cita['estado'] == 'pendiente'): ?>
                            <div class="vet-asignar-box">
                                <form method="POST" action="citas_process.php" class="row align-items-end">
                                    <input type="hidden" name="action" value="asignar_veterinario">
                                    <input type="hidden" name="cita_id" value="<?php echo $cita['id']; ?>">
                                    <div class="col-md-5">
                                        <label style="color: #4ec9b0; font-size: 12px;">Asignar Veterinario</label>
                                        <select name="veterinario_id" required class="form-control form-control-sm"
                                                style="background: #1a1a1a; border: 1px solid #4ec9b0; color: #fff;">
                                            <option value="">Seleccionar...</option>
                                            <?php foreach ($veterinarios as $vet): ?>
                                                <option value="<?php echo $vet['id']; ?>">
                                                    <?php echo htmlspecialchars($vet['username']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label style="color: #4ec9b0; font-size: 12px;">Consultorio</label>
                                        <input type="text" name="consultorio" class="form-control form-control-sm" 
                                               placeholder="Ej: Consultorio 1"
                                               style="background: #1a1a1a; border: 1px solid #4ec9b0; color: #fff;">
                                    </div>
                                    <div class="col-md-3">
                                        <button type="submit" class="btn btn-sm btn-success btn-block">
                                            ✓ Asignar y Confirmar
                                        </button>
                                    </div>
                                </form>
                            </div>
                            <?php elseif ($cita['veterinario_id']): ?>
                            <div class="detalle-box" style="margin-top: 10px; background: #1a3d1a;">
                                <strong>👨‍⚕️ Veterinario Asignado</strong>
                                <p>Dr/a. <?php echo htmlspecialchars($cita['veterinario_nombre']); ?>
                                   <?php if ($cita['consultorio']): ?>
                                       - <?php echo htmlspecialchars($cita['consultorio']); ?>
                                   <?php endif; ?>
                                </p>
                            </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
// Configurar locale español para fechas
<?php setlocale(LC_TIME, 'es_ES.UTF-8', 'es_ES', 'spanish'); ?>
</script>

<?php include("includes/footer.php"); ?>
