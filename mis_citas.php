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
$filtro_estado = isset($_GET['estado']) ? $_GET['estado'] : '';
$filtro_tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';

// Construir consulta con filtros
$where_conditions = ["c.usuario_id = :user_id"];
$params = [':user_id' => $_SESSION['user_id']];

if ($filtro_estado) {
    $where_conditions[] = "c.estado = :estado";
    $params[':estado'] = $filtro_estado;
}

if ($filtro_tipo) {
    $where_conditions[] = "c.tipo_cita = :tipo";
    $params[':tipo'] = $filtro_tipo;
}

$where_sql = implode(' AND ', $where_conditions);

// Obtener citas del usuario
$sql = "
    SELECT 
        c.*,
        m.nombre as mascota_nombre,
        m.especie,
        m.foto as mascota_foto,
        u.username as veterinario_nombre
    FROM citas c
    JOIN mascotas m ON c.mascota_id = m.id
    LEFT JOIN usuarios u ON c.veterinario_id = u.id
    WHERE $where_sql
    ORDER BY c.fecha_hora DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$citas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Contar citas por estado
$stmt_stats = $conn->prepare("
    SELECT estado, COUNT(*) as total
    FROM citas
    WHERE usuario_id = :user_id
    GROUP BY estado
");
$stmt_stats->execute([':user_id' => $_SESSION['user_id']]);
$stats = $stmt_stats->fetchAll(PDO::FETCH_KEY_PAIR);

include("includes/header.php");
?>

<link rel="stylesheet" href="css/mascotas.css">

<style>
.cita-card {
    background: linear-gradient(135deg, #2d2d2d 0%, #1a1a1a 100%);
    border: 1px solid #333;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
    transition: all 0.3s ease;
}

.cita-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(78, 201, 176, 0.2);
    border-color: #4ec9b0;
}

.cita-header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid #333;
}

.cita-mascota {
    display: flex;
    align-items: center;
    gap: 15px;
}

.mascota-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #4ec9b0;
}

.mascota-info h4 {
    color: #4ec9b0;
    margin: 0 0 5px 0;
    font-size: 18px;
}

.mascota-info p {
    color: #888;
    margin: 0;
    font-size: 14px;
}

.cita-estado {
    padding: 6px 15px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
}

.estado-pendiente { background: #ffc107; color: #000; }
.estado-confirmada { background: #4ec9b0; color: #fff; }
.estado-completada { background: #28a745; color: #fff; }
.estado-cancelada { background: #dc3545; color: #fff; }
.estado-en_proceso { background: #17a2b8; color: #fff; }
.estado-no_asistio { background: #6c757d; color: #fff; }

.cita-body {
    margin-bottom: 15px;
}

.cita-detalle {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 15px;
}

.detalle-item {
    display: flex;
    align-items: start;
    gap: 10px;
}

.detalle-item .icon {
    font-size: 20px;
}

.detalle-item .info strong {
    display: block;
    color: #888;
    font-size: 12px;
    margin-bottom: 3px;
}

.detalle-item .info span {
    color: #fff;
    font-size: 14px;
}

.cita-motivo {
    background: #252525;
    padding: 12px;
    border-radius: 8px;
    border-left: 3px solid #4ec9b0;
    margin-top: 10px;
}

.cita-motivo strong {
    display: block;
    color: #4ec9b0;
    margin-bottom: 5px;
    font-size: 13px;
}

.cita-motivo p {
    color: #ddd;
    margin: 0;
    font-size: 14px;
    line-height: 1.5;
}

.cita-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding-top: 15px;
    border-top: 1px solid #333;
}

.btn-action {
    padding: 8px 16px;
    border-radius: 6px;
    border: none;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
}

.btn-edit {
    background: #4ec9b0;
    color: #fff;
}

.btn-edit:hover {
    background: #3da892;
    color: #fff;
}

.btn-cancel-cita {
    background: #dc3545;
    color: #fff;
}

.btn-cancel-cita:hover {
    background: #c82333;
}

.btn-view {
    background: #6c757d;
    color: #fff;
}

.btn-view:hover {
    background: #5a6268;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    margin-bottom: 30px;
}

.stat-card {
    background: linear-gradient(135deg, #2d2d2d 0%, #1a1a1a 100%);
    padding: 15px;
    border-radius: 8px;
    border: 1px solid #333;
    text-align: center;
}

.stat-card h4 {
    color: #888;
    font-size: 12px;
    margin: 0 0 5px 0;
    text-transform: uppercase;
}

.stat-card .number {
    color: #4ec9b0;
    font-size: 28px;
    font-weight: bold;
}

.filters {
    background: #2d2d2d;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.filter-row {
    display: flex;
    gap: 15px;
    align-items: end;
    flex-wrap: wrap;
}

.filter-group {
    flex: 1;
    min-width: 200px;
}

.filter-group label {
    display: block;
    color: #888;
    font-size: 13px;
    margin-bottom: 5px;
}

.filter-group select {
    width: 100%;
    padding: 10px;
    background: #1a1a1a;
    border: 1px solid #444;
    border-radius: 6px;
    color: #fff;
}

.btn-filter {
    padding: 10px 20px;
    background: #4ec9b0;
    color: #fff;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #888;
}

.empty-state .icon {
    font-size: 64px;
    margin-bottom: 20px;
}
</style>

<div class="container-fluid py-5">
    <div class="row justify-content-center">
        <div class="col-xl-10">
            
            <!-- Encabezado -->
            <div class="page-header text-center mb-4">
                <h1 class="page-title">
                    <span class="icon">📅</span>
                    Mis Citas
                </h1>
                <p class="page-subtitle">Administra tus citas veterinarias</p>
            </div>

            <!-- Botón agregar -->
            <div class="text-right mb-4">
                <a href="agregar_cita.php" class="btn-submit">
                    <span>➕</span> Nueva Cita
                </a>
            </div>

            <!-- Estadísticas -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h4>Total</h4>
                    <div class="number"><?php echo array_sum($stats); ?></div>
                </div>
                <div class="stat-card">
                    <h4>Pendientes</h4>
                    <div class="number"><?php echo $stats['pendiente'] ?? 0; ?></div>
                </div>
                <div class="stat-card">
                    <h4>Confirmadas</h4>
                    <div class="number"><?php echo $stats['confirmada'] ?? 0; ?></div>
                </div>
                <div class="stat-card">
                    <h4>Completadas</h4>
                    <div class="number"><?php echo $stats['completada'] ?? 0; ?></div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="filters">
                <form method="GET" action="">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label>Estado</label>
                            <select name="estado">
                                <option value="">Todos los estados</option>
                                <option value="pendiente" <?php echo $filtro_estado == 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                <option value="confirmada" <?php echo $filtro_estado == 'confirmada' ? 'selected' : ''; ?>>Confirmada</option>
                                <option value="en_proceso" <?php echo $filtro_estado == 'en_proceso' ? 'selected' : ''; ?>>En Proceso</option>
                                <option value="completada" <?php echo $filtro_estado == 'completada' ? 'selected' : ''; ?>>Completada</option>
                                <option value="cancelada" <?php echo $filtro_estado == 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                                <option value="no_asistio" <?php echo $filtro_estado == 'no_asistio' ? 'selected' : ''; ?>>No Asistió</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Tipo</label>
                            <select name="tipo">
                                <option value="">Todos los tipos</option>
                                <option value="consulta" <?php echo $filtro_tipo == 'consulta' ? 'selected' : ''; ?>>Consulta General</option>
                                <option value="vacunacion" <?php echo $filtro_tipo == 'vacunacion' ? 'selected' : ''; ?>>Vacunación</option>
                                <option value="control" <?php echo $filtro_tipo == 'control' ? 'selected' : ''; ?>>Control de Rutina</option>
                                <option value="emergencia" <?php echo $filtro_tipo == 'emergencia' ? 'selected' : ''; ?>>Emergencia</option>
                                <option value="cirugia" <?php echo $filtro_tipo == 'cirugia' ? 'selected' : ''; ?>>Cirugía</option>
                                <option value="estetica" <?php echo $filtro_tipo == 'estetica' ? 'selected' : ''; ?>>Estética</option>
                                <option value="otro" <?php echo $filtro_tipo == 'otro' ? 'selected' : ''; ?>>Otro</option>
                            </select>
                        </div>
                        <button type="submit" class="btn-filter">Filtrar</button>
                        <?php if ($filtro_estado || $filtro_tipo): ?>
                            <a href="mis_citas.php" class="btn-action btn-view">Limpiar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Lista de citas -->
            <?php if (empty($citas)): ?>
                <div class="empty-state">
                    <div class="icon">📅</div>
                    <h3>No tienes citas<?php echo ($filtro_estado || $filtro_tipo) ? ' con estos filtros' : ''; ?></h3>
                    <p>Solicita tu primera cita para tu mascota</p>
                    <a href="agregar_cita.php" class="btn-submit mt-3">
                        <span>➕</span> Nueva Cita
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($citas as $cita): ?>
                    <div class="cita-card">
                        <div class="cita-header">
                            <div class="cita-mascota">
                                <img src="<?php echo $cita['mascota_foto'] ? 'uploads/mascotas/' . $cita['mascota_foto'] : 'images/default-pet.png'; ?>" 
                                     alt="<?php echo htmlspecialchars($cita['mascota_nombre']); ?>" 
                                     class="mascota-avatar">
                                <div class="mascota-info">
                                    <h4><?php echo htmlspecialchars($cita['mascota_nombre']); ?></h4>
                                    <p><?php echo htmlspecialchars($cita['especie']); ?></p>
                                </div>
                            </div>
                            <span class="cita-estado estado-<?php echo $cita['estado']; ?>">
                                <?php echo str_replace('_', ' ', $cita['estado']); ?>
                            </span>
                        </div>

                        <div class="cita-body">
                            <div class="cita-detalle">
                                <div class="detalle-item">
                                    <div class="icon">📅</div>
                                    <div class="info">
                                        <strong>FECHA Y HORA</strong>
                                        <span><?php echo date('d/m/Y H:i', strtotime($cita['fecha_hora'])); ?></span>
                                    </div>
                                </div>

                                <div class="detalle-item">
                                    <div class="icon">🏥</div>
                                    <div class="info">
                                        <strong>TIPO</strong>
                                        <span><?php 
                                            $tipos = [
                                                'consulta' => 'Consulta General',
                                                'vacunacion' => 'Vacunación',
                                                'control' => 'Control de Rutina',
                                                'emergencia' => 'Emergencia',
                                                'cirugia' => 'Cirugía',
                                                'estetica' => 'Estética',
                                                'otro' => 'Otro'
                                            ];
                                            echo $tipos[$cita['tipo_cita']];
                                        ?></span>
                                    </div>
                                </div>

                                <div class="detalle-item">
                                    <div class="icon">⏱️</div>
                                    <div class="info">
                                        <strong>DURACIÓN</strong>
                                        <span><?php echo $cita['duracion_minutos']; ?> minutos</span>
                                    </div>
                                </div>

                                <?php if ($cita['veterinario_nombre']): ?>
                                <div class="detalle-item">
                                    <div class="icon">👨‍⚕️</div>
                                    <div class="info">
                                        <strong>VETERINARIO</strong>
                                        <span>Dr/a. <?php echo htmlspecialchars($cita['veterinario_nombre']); ?></span>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if ($cita['consultorio']): ?>
                                <div class="detalle-item">
                                    <div class="icon">🚪</div>
                                    <div class="info">
                                        <strong>CONSULTORIO</strong>
                                        <span><?php echo htmlspecialchars($cita['consultorio']); ?></span>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="cita-motivo">
                                <strong>MOTIVO:</strong>
                                <p><?php echo nl2br(htmlspecialchars($cita['motivo'])); ?></p>
                            </div>

                            <?php if ($cita['observaciones']): ?>
                            <div class="cita-motivo" style="border-left-color: #888; margin-top: 10px;">
                                <strong style="color: #888;">OBSERVACIONES:</strong>
                                <p><?php echo nl2br(htmlspecialchars($cita['observaciones'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="cita-footer">
                            <?php if ($cita['estado'] == 'pendiente' || $cita['estado'] == 'confirmada'): ?>
                                <a href="editar_cita.php?id=<?php echo $cita['id']; ?>" class="btn-action btn-edit">
                                    ✏️ Editar
                                </a>
                                <button onclick="cancelarCita(<?php echo $cita['id']; ?>)" class="btn-action btn-cancel-cita">
                                    ❌ Cancelar Cita
                                </button>
                            <?php endif; ?>
                            
                            <?php if ($cita['consulta_id']): ?>
                                <a href="historial.php?mascota=<?php echo $cita['mascota_id']; ?>" class="btn-action btn-view">
                                    📋 Ver Consulta
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

        </div>
    </div>
</div>

<!-- Modal Cancelar Cita -->
<div class="modal fade" id="modalCancelar" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content" style="background: #2d2d2d; color: #fff;">
            <div class="modal-header" style="border-bottom: 1px solid #444;">
                <h5 class="modal-title">Cancelar Cita</h5>
                <button type="button" class="close" data-dismiss="modal" style="color: #fff;">
                    <span>&times;</span>
                </button>
            </div>
            <form id="formCancelar" action="citas_process.php" method="POST">
                <input type="hidden" name="action" value="cancelar">
                <input type="hidden" name="cita_id" id="cita_id_cancelar">
                <div class="modal-body">
                    <p>¿Estás seguro de que deseas cancelar esta cita?</p>
                    <div class="form-group">
                        <label>Motivo de cancelación:</label>
                        <textarea name="motivo_cancelacion" class="form-control" rows="3" 
                                  style="background: #1a1a1a; border: 1px solid #444; color: #fff;"
                                  placeholder="Opcional: describe el motivo de la cancelación..."></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #444;">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">No, mantener</button>
                    <button type="submit" class="btn btn-danger">Sí, cancelar cita</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function cancelarCita(id) {
    document.getElementById('cita_id_cancelar').value = id;
    $('#modalCancelar').modal('show');
}
</script>

<?php include("includes/footer.php"); ?>
