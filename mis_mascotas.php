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
    
    // Obtener mascotas del usuario
    $stmt = $conn->prepare("SELECT * FROM mascotas WHERE usuario_id = :usuario_id ORDER BY fecha_registro DESC");
    $stmt->execute([':usuario_id' => $_SESSION['user_id']]);
    $mascotas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Error al cargar las mascotas: " . $e->getMessage();
}

include("includes/header.php");
?>

<link rel="stylesheet" href="css/mascotas.css">

<div class="container-fluid py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
            
            <!-- Header -->
            <div class="mascotas-header">
                <div>
                    <h1 class="page-title">
                        <span class="icon">🐾</span>
                        Mis Mascotas
                    </h1>
                    <p class="page-subtitle">Gestiona el perfil de tus compañeros</p>
                </div>
                <a href="agregar_mascota.php" class="btn-add-pet">
                    <span>+</span> Agregar Mascota
                </a>
            </div>

            <!-- Mensajes -->
            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php 
                    echo htmlspecialchars($_SESSION['success']); 
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?php 
                    echo htmlspecialchars($_SESSION['error']); 
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <!-- Lista de Mascotas -->
            <?php if (empty($mascotas)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🐶</div>
                    <h3>Aún no tienes mascotas registradas</h3>
                    <p>Comienza agregando información de tu primera mascota</p>
                    <a href="agregar_mascota.php" class="btn-primary">
                        <span>+</span> Agregar Primera Mascota
                    </a>
                </div>
            <?php else: ?>
                <div class="mascotas-grid">
                    <?php foreach ($mascotas as $mascota): ?>
                        <div class="mascota-card">
                            <div class="mascota-photo">
                                <?php if ($mascota['foto']): ?>
                                    <img src="<?php echo htmlspecialchars($mascota['foto']); ?>" alt="<?php echo htmlspecialchars($mascota['nombre']); ?>">
                                <?php else: ?>
                                    <div class="mascota-photo-placeholder">
                                        <span><?php echo strtoupper(substr($mascota['nombre'], 0, 2)); ?></span>
                                    </div>
                                <?php endif; ?>
                                <div class="mascota-badge">
                                    <?php echo $mascota['especie'] == 'Perro' ? '🐕' : ($mascota['especie'] == 'Gato' ? '🐱' : '🐾'); ?>
                                </div>
                            </div>
                            
                            <div class="mascota-info">
                                <h3 class="mascota-nombre"><?php echo htmlspecialchars($mascota['nombre']); ?></h3>
                                <p class="mascota-raza">
                                    <?php echo htmlspecialchars($mascota['raza'] ?: $mascota['especie']); ?>
                                </p>
                                
                                <div class="mascota-details">
                                    <div class="detail-item">
                                        <span class="detail-icon">🎂</span>
                                        <span>
                                            <?php 
                                            if ($mascota['edad_anos'] || $mascota['edad_meses']) {
                                                echo ($mascota['edad_anos'] ?? 0) . ' años, ' . ($mascota['edad_meses'] ?? 0) . ' meses';
                                            } else {
                                                echo 'Edad no especificada';
                                            }
                                            ?>
                                        </span>
                                    </div>
                                    
                                    <div class="detail-item">
                                        <span class="detail-icon">⚖️</span>
                                        <span><?php echo $mascota['peso'] ? $mascota['peso'] . ' kg' : 'No especificado'; ?></span>
                                    </div>
                                    
                                    <div class="detail-item">
                                        <span class="detail-icon"><?php echo $mascota['sexo'] == 'Macho' ? '♂️' : '♀️'; ?></span>
                                        <span><?php echo htmlspecialchars($mascota['sexo']); ?></span>
                                    </div>
                                </div>

                                <?php if ($mascota['microchip']): ?>
                                    <div class="mascota-chip">
                                        <span>💳</span> Microchip: <?php echo htmlspecialchars($mascota['microchip']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mascota-actions">
                                <a href="ver_mascota.php?id=<?php echo $mascota['id']; ?>" class="btn-action btn-view">
                                    👁️ Ver Perfil
                                </a>
                                <a href="editar_mascota.php?id=<?php echo $mascota['id']; ?>" class="btn-action btn-edit">
                                    ✏️ Editar
                                </a>
                                <button onclick="confirmarEliminarMascota(<?php echo $mascota['id']; ?>, '<?php echo htmlspecialchars($mascota['nombre'], ENT_QUOTES); ?>')" class="btn-action btn-delete" style="background: #ff6b6b;">
                                    🗑️ Eliminar
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
        </div>
    </div>
</div>

<!-- Modal de confirmación de eliminación -->
<div class="modal fade" id="modalEliminarMascota" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 15px; border: 3px solid #ff6b6b;">
            <div class="modal-header" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%); color: white; border-radius: 12px 12px 0 0;">
                <h5 class="modal-title">
                    <span style="font-size: 1.5rem;">⚠️</span>
                    Confirmar Eliminación
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: white;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="padding: 30px;">
                <p style="font-size: 1.1rem; margin-bottom: 15px;">
                    ¿Estás seguro de que deseas eliminar a <strong id="mascotaNombreEliminar"></strong>?
                </p>
                <p style="color: #666;">
                    Esta acción no se puede deshacer. Se eliminará toda la información y el historial médico asociado.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <form id="formEliminarMascota" action="mascotas_process.php" method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="eliminar">
                    <input type="hidden" name="id" id="mascotaIdEliminar">
                    <button type="submit" class="btn btn-danger">
                        🗑️ Eliminar Definitivamente
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmarEliminarMascota(id, nombre) {
    document.getElementById('mascotaIdEliminar').value = id;
    document.getElementById('mascotaNombreEliminar').textContent = nombre;
    $('#modalEliminarMascota').modal('show');
}
</script>

<?php include("includes/footer.php"); ?>
