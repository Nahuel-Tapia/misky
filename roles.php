<?php 
session_start();
require_once 'includes/permisos.php';

// Verificar autenticación
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Solo admin puede acceder
requiereRol('admin', 'index.php');

// Conexión a la base de datos
$conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Obtener todos los roles
$stmt = $conn->prepare("SELECT * FROM roles ORDER BY es_sistema DESC, nombre");
$stmt->execute();
$roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas
$stmt_stats = $conn->prepare("
    SELECT 
        r.id,
        r.nombre_display,
        r.color,
        r.icono,
        COUNT(u.id) as total_usuarios
    FROM roles r
    LEFT JOIN usuarios u ON r.id = u.rol_id
    WHERE r.activo = TRUE
    GROUP BY r.id
    ORDER BY total_usuarios DESC
");
$stmt_stats->execute();
$stats_roles = $stmt_stats->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Roles - MISKY</title>
    <link rel="stylesheet" href="css/perfil.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        .roles-container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .roles-grid {
            display: grid;
            gap: 25px;
            margin-top: 30px;
        }
        
        .rol-card {
            background: #2d2d2d;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
            border-left: 4px solid #4ec9b0;
        }
        
        .rol-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.4);
        }
        
        .rol-card.sistema {
            border-left-color: #ffd93d;
            background: linear-gradient(135deg, #2d2d2d 0%, #3a3a3a 100%);
        }
        
        .rol-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .rol-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .rol-icon {
            font-size: 32px;
        }
        
        .rol-info h3 {
            color: #fff;
            margin: 0;
            font-size: 22px;
        }
        
        .rol-info p {
            color: #aaa;
            margin: 5px 0 0 0;
            font-size: 14px;
        }
        
        .rol-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .badge-sistema {
            background: #ffd93d;
            color: #2d2d2d;
        }
        
        .badge-custom {
            background: #4ec9b0;
            color: white;
        }
        
        .rol-stats {
            display: flex;
            gap: 20px;
            margin: 15px 0;
        }
        
        .stat-item {
            flex: 1;
            background: #1a1a1a;
            padding: 12px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: #4ec9b0;
        }
        
        .stat-label {
            color: #aaa;
            font-size: 12px;
            margin-top: 5px;
        }
        
        .permisos-list {
            background: #1a1a1a;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
        }
        
        .permisos-list h4 {
            color: #4ec9b0;
            margin: 0 0 10px 0;
            font-size: 14px;
        }
        
        .permiso-item {
            display: inline-block;
            background: #2d2d2d;
            padding: 5px 10px;
            border-radius: 5px;
            margin: 3px;
            font-size: 12px;
            color: #ccc;
        }
        
        .rol-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn-sm {
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .btn-edit {
            background: #4ec9b0;
            color: white;
        }
        
        .btn-edit:hover {
            background: #3a9a82;
        }
        
        .btn-delete {
            background: #ff6b6b;
            color: white;
        }
        
        .btn-delete:hover {
            background: #ee5a52;
        }
        
        .btn-delete:disabled {
            background: #555;
            cursor: not-allowed;
            opacity: 0.5;
        }
        
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .overview-card {
            background: #2d2d2d;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
        }
        
        .overview-icon {
            font-size: 36px;
            margin-bottom: 10px;
        }
        
        .overview-value {
            font-size: 32px;
            font-weight: 700;
            color: #4ec9b0;
        }
        
        .overview-label {
            color: #aaa;
            font-size: 14px;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="roles-container">
        <div class="profile-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1>👑 Gestión de Roles</h1>
                <p>Administra roles y permisos del sistema</p>
            </div>
            <a href="gestionar_rol.php" class="btn-profile">➕ Nuevo Rol</a>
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

        <!-- Estadísticas generales -->
        <div class="stats-overview">
            <?php foreach($stats_roles as $stat): ?>
                <div class="overview-card" style="border-left: 4px solid <?php echo $stat['color']; ?>">
                    <div class="overview-icon"><?php echo $stat['icono']; ?></div>
                    <div class="overview-value"><?php echo $stat['total_usuarios']; ?></div>
                    <div class="overview-label"><?php echo htmlspecialchars($stat['nombre_display']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Lista de roles -->
        <div class="roles-grid">
            <?php foreach($roles as $rol): ?>
                <?php 
                $permisos = json_decode($rol['permisos'], true);
                ?>
                <div class="rol-card <?php echo $rol['es_sistema'] ? 'sistema' : ''; ?>" 
                     style="border-left-color: <?php echo $rol['color']; ?>">
                    
                    <div class="rol-header">
                        <div class="rol-title">
                            <div class="rol-icon" style="color: <?php echo $rol['color']; ?>">
                                <?php echo $rol['icono']; ?>
                            </div>
                            <div class="rol-info">
                                <h3><?php echo htmlspecialchars($rol['nombre_display']); ?></h3>
                                <p><?php echo htmlspecialchars($rol['descripcion']); ?></p>
                            </div>
                        </div>
                        <span class="rol-badge <?php echo $rol['es_sistema'] ? 'badge-sistema' : 'badge-custom'; ?>">
                            <?php echo $rol['es_sistema'] ? 'Sistema' : 'Personalizado'; ?>
                        </span>
                    </div>

                    <!-- Permisos -->
                    <div class="permisos-list">
                        <h4>🔐 Permisos asignados</h4>
                        <?php foreach($permisos as $modulo => $acciones): ?>
                            <div style="margin-bottom: 8px;">
                                <strong style="color: #fff; font-size: 13px;">
                                    <?php echo ucfirst($modulo); ?>:
                                </strong>
                                <?php foreach($acciones as $accion): ?>
                                    <span class="permiso-item">
                                        <?php 
                                        $iconos = [
                                            'crear' => '➕',
                                            'editar' => '✏️',
                                            'eliminar' => '🗑️',
                                            'ver' => '👁️',
                                            'exportar' => '📥'
                                        ];
                                        echo ($iconos[$accion] ?? '•') . ' ' . ucfirst($accion);
                                        ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Acciones -->
                    <div class="rol-actions">
                        <a href="gestionar_rol.php?id=<?php echo $rol['id']; ?>" class="btn-sm btn-edit">
                            ✏️ Editar
                        </a>
                        <?php if(!$rol['es_sistema']): ?>
                            <button onclick="confirmarEliminar(<?php echo $rol['id']; ?>, '<?php echo htmlspecialchars($rol['nombre_display']); ?>')" 
                                    class="btn-sm btn-delete">
                                🗑️ Eliminar
                            </button>
                        <?php else: ?>
                            <button class="btn-sm btn-delete" disabled title="Los roles del sistema no se pueden eliminar">
                                🔒 Protegido
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Modal de confirmación -->
    <div id="deleteModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2 style="color: #ff6b6b;">⚠️ Confirmar Eliminación</h2>
                <span class="close-modal" onclick="cerrarModal()">&times;</span>
            </div>
            <div class="modal-body">
                <p>¿Estás seguro de que deseas eliminar el rol <strong id="rolNombre"></strong>?</p>
                <p style="color: #ffd93d;">⚠️ Los usuarios con este rol serán asignados al rol "Usuario" por defecto.</p>
            </div>
            <form method="POST" action="rol_process.php">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="rol_id" id="rolIdDelete">
                <div class="modal-buttons">
                    <button type="submit" class="btn-profile btn-danger">🗑️ Eliminar Rol</button>
                    <button type="button" class="btn-profile btn-secondary" onclick="cerrarModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function confirmarEliminar(rolId, rolNombre) {
            document.getElementById('rolIdDelete').value = rolId;
            document.getElementById('rolNombre').textContent = rolNombre;
            document.getElementById('deleteModal').style.display = 'block';
        }

        function cerrarModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target == modal) {
                cerrarModal();
            }
        }
    </script>

<?php include 'includes/footer.php'; ?>
</body>
</html>
