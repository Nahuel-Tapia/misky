<?php 
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Verificar que se proporcionó un ID
if (!isset($_GET['id'])) {
    $_SESSION['error'] = "No se especificó la mascota";
    header("Location: mis_mascotas.php");
    exit();
}

$mascota_id = $_GET['id'];

// Conexión a la base de datos
$host = "localhost";
$dbname = "misky_vet";
$username = "root";
$password = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Obtener datos de la mascota (verificar que pertenece al usuario)
    $stmt = $conn->prepare("SELECT * FROM mascotas WHERE id = :id AND usuario_id = :usuario_id");
    $stmt->execute([
        ':id' => $mascota_id,
        ':usuario_id' => $_SESSION['user_id']
    ]);
    $mascota = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$mascota) {
        $_SESSION['error'] = "Mascota no encontrada";
        header("Location: mis_mascotas.php");
        exit();
    }
    
} catch(PDOException $e) {
    $_SESSION['error'] = "Error al cargar la mascota: " . $e->getMessage();
    header("Location: mis_mascotas.php");
    exit();
}

include("includes/header.php");
?>

<link rel="stylesheet" href="css/mascotas.css">

<div class="container-fluid py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
            
            <!-- Encabezado con botones -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <a href="mis_mascotas.php" class="btn btn-outline-secondary">
                    ← Volver a Mis Mascotas
                </a>
                <div>
                    <a href="editar_mascota.php?id=<?php echo $mascota['id']; ?>" class="btn btn-outline-primary" style="border-color: #4ec9b0; color: #4ec9b0;">
                        ✏️ Editar
                    </a>
                    <button type="button" class="btn btn-outline-danger" onclick="confirmarEliminacion()">
                        🗑️ Eliminar
                    </button>
                </div>
            </div>

            <!-- Perfil de la mascota -->
            <div class="card shadow-lg" style="border-radius: 20px; border: 3px solid #4ec9b0; overflow: hidden;">
                
                <!-- Cabecera con foto -->
                <div class="card-header" style="background: linear-gradient(135deg, #4ec9b0 0%, #5a9b8e 100%); padding: 0; height: 250px; position: relative;">
                    <?php if ($mascota['foto']): ?>
                        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 180px; height: 180px; border-radius: 50%; border: 5px solid white; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.3); background: white;">
                            <img src="<?php echo htmlspecialchars($mascota['foto']); ?>" alt="<?php echo htmlspecialchars($mascota['nombre']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                    <?php else: ?>
                        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 180px; height: 180px; border-radius: 50%; border: 5px solid white; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.3); background: white; display: flex; align-items: center; justify-content: center; font-size: 4rem; color: #4ec9b0;">
                            <?php echo $mascota['especie'] == 'Perro' ? '🐕' : ($mascota['especie'] == 'Gato' ? '🐱' : '🐾'); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Información principal -->
                <div class="card-body" style="padding-top: 110px;">
                    <div class="text-center mb-4">
                        <h1 style="font-size: 2.5rem; color: #2d2d2d; margin-bottom: 10px;">
                            <?php echo htmlspecialchars($mascota['nombre']); ?>
                            <span style="font-size: 1.5rem;">
                                <?php echo $mascota['sexo'] == 'Macho' ? '♂️' : '♀️'; ?>
                            </span>
                        </h1>
                        <p style="font-size: 1.2rem; color: #666;">
                            <?php echo htmlspecialchars($mascota['raza'] ?: $mascota['especie']); ?>
                        </p>
                    </div>

                    <!-- Secciones de información -->
                    <div class="row">
                        <!-- Información Básica -->
                        <div class="col-md-6 mb-4">
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 15px; height: 100%;">
                                <h5 style="color: #4ec9b0; margin-bottom: 20px; border-bottom: 2px solid #4ec9b0; padding-bottom: 10px;">
                                    <span style="font-size: 1.3rem;">ℹ️</span> Información Básica
                                </h5>
                                
                                <div class="info-row">
                                    <strong>🐾 Especie:</strong>
                                    <span><?php echo htmlspecialchars($mascota['especie']); ?></span>
                                </div>
                                
                                <?php if ($mascota['raza']): ?>
                                <div class="info-row">
                                    <strong>🎨 Raza:</strong>
                                    <span><?php echo htmlspecialchars($mascota['raza']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <div class="info-row">
                                    <strong>⚧️ Sexo:</strong>
                                    <span><?php echo htmlspecialchars($mascota['sexo']); ?></span>
                                </div>
                                
                                <div class="info-row">
                                    <strong>🎂 Edad:</strong>
                                    <span>
                                        <?php 
                                        if ($mascota['edad_anos'] || $mascota['edad_meses']) {
                                            echo ($mascota['edad_anos'] ?? 0) . ' años, ' . ($mascota['edad_meses'] ?? 0) . ' meses';
                                        } else {
                                            echo 'No especificada';
                                        }
                                        ?>
                                    </span>
                                </div>
                                
                                <?php if ($mascota['fecha_nacimiento']): ?>
                                <div class="info-row">
                                    <strong>📅 Fecha de Nacimiento:</strong>
                                    <span><?php echo date('d/m/Y', strtotime($mascota['fecha_nacimiento'])); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($mascota['peso']): ?>
                                <div class="info-row">
                                    <strong>⚖️ Peso:</strong>
                                    <span><?php echo htmlspecialchars($mascota['peso']); ?> kg</span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($mascota['color']): ?>
                                <div class="info-row">
                                    <strong>🎨 Color:</strong>
                                    <span><?php echo htmlspecialchars($mascota['color']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($mascota['microchip']): ?>
                                <div class="info-row">
                                    <strong>💳 Microchip:</strong>
                                    <span><?php echo htmlspecialchars($mascota['microchip']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Información de Salud -->
                        <div class="col-md-6 mb-4">
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 15px; height: 100%;">
                                <h5 style="color: #4ec9b0; margin-bottom: 20px; border-bottom: 2px solid #4ec9b0; padding-bottom: 10px;">
                                    <span style="font-size: 1.3rem;">💊</span> Información de Salud
                                </h5>
                                
                                <div class="info-row">
                                    <strong>💉 Vacunado:</strong>
                                    <span><?php echo $mascota['vacunado'] ? '✅ Sí' : '❌ No'; ?></span>
                                </div>
                                
                                <div class="info-row">
                                    <strong>✂️ Esterilizado:</strong>
                                    <span><?php echo $mascota['esterilizado'] ? '✅ Sí' : '❌ No'; ?></span>
                                </div>
                                
                                <?php if ($mascota['alergias']): ?>
                                <div class="info-row" style="display: block; margin-top: 15px;">
                                    <strong>⚠️ Alergias:</strong>
                                    <p style="margin-top: 8px; padding: 10px; background: white; border-radius: 8px; white-space: pre-wrap;"><?php echo htmlspecialchars($mascota['alergias']); ?></p>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($mascota['enfermedades']): ?>
                                <div class="info-row" style="display: block; margin-top: 15px;">
                                    <strong>🏥 Enfermedades:</strong>
                                    <p style="margin-top: 8px; padding: 10px; background: white; border-radius: 8px; white-space: pre-wrap;"><?php echo htmlspecialchars($mascota['enfermedades']); ?></p>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($mascota['medicamentos']): ?>
                                <div class="info-row" style="display: block; margin-top: 15px;">
                                    <strong>💊 Medicamentos:</strong>
                                    <p style="margin-top: 8px; padding: 10px; background: white; border-radius: 8px; white-space: pre-wrap;"><?php echo htmlspecialchars($mascota['medicamentos']); ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Notas Adicionales -->
                    <?php if ($mascota['notas']): ?>
                    <div class="row">
                        <div class="col-12">
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 15px;">
                                <h5 style="color: #4ec9b0; margin-bottom: 15px; border-bottom: 2px solid #4ec9b0; padding-bottom: 10px;">
                                    <span style="font-size: 1.3rem;">📝</span> Notas Adicionales
                                </h5>
                                <p style="margin: 0; padding: 10px; background: white; border-radius: 8px; white-space: pre-wrap;">
                                    <?php echo htmlspecialchars($mascota['notas']); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Fecha de registro -->
                    <div class="text-center mt-4" style="padding-top: 20px; border-top: 1px solid #ddd;">
                        <small style="color: #888;">
                            📅 Registrado el <?php echo date('d/m/Y', strtotime($mascota['fecha_registro'])); ?>
                        </small>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Modal de confirmación de eliminación -->
<div class="modal fade" id="modalEliminar" tabindex="-1" role="dialog">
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
                    ¿Estás seguro de que deseas eliminar a <strong><?php echo htmlspecialchars($mascota['nombre']); ?></strong>?
                </p>
                <p style="color: #666;">
                    Esta acción no se puede deshacer. Se eliminará toda la información y el historial médico asociado.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <form action="mascotas_process.php" method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="eliminar">
                    <input type="hidden" name="id" value="<?php echo $mascota['id']; ?>">
                    <button type="submit" class="btn btn-danger">
                        🗑️ Eliminar Definitivamente
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.info-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #e0e0e0;
}

.info-row:last-child {
    border-bottom: none;
}

.info-row strong {
    color: #2d2d2d;
    flex-shrink: 0;
}

.info-row span {
    color: #666;
    text-align: right;
}
</style>

<script>
function confirmarEliminacion() {
    $('#modalEliminar').modal('show');
}
</script>

<?php include("includes/footer.php"); ?>
