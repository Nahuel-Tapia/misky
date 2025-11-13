<?php 
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Verificar que se proporcionó un ID
if (!isset($_GET['id'])) {
    $_SESSION['error'] = "No se especificó la mascota a editar";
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
        $_SESSION['error'] = "Mascota no encontrada o no tienes permiso para editarla";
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
        <div class="col-lg-8 col-xl-7">
            <!-- Encabezado -->
            <div class="page-header text-center mb-5">
                <h1 class="page-title">
                    <span class="icon">✏️</span>
                    Editar Mascota
                </h1>
                <p class="page-subtitle">Actualiza la información de <?php echo htmlspecialchars($mascota['nombre']); ?></p>
            </div>

            <!-- Formulario -->
            <div class="form-card">
                <form action="mascotas_process.php" method="POST" enctype="multipart/form-data" id="formMascota">
                    <input type="hidden" name="action" value="editar">
                    <input type="hidden" name="id" value="<?php echo $mascota['id']; ?>">
                    
                    <!-- Sección: Foto de perfil -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">📸</span>
                            Foto de Perfil
                        </h3>
                        
                        <div class="photo-upload-container">
                            <div class="photo-preview" id="photoPreview">
                                <?php if ($mascota['foto']): ?>
                                    <img id="photoImg" src="<?php echo htmlspecialchars($mascota['foto']); ?>" alt="<?php echo htmlspecialchars($mascota['nombre']); ?>">
                                <?php else: ?>
                                    <div class="photo-placeholder">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" fill="currentColor" viewBox="0 0 16 16">
                                            <path d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm2-3a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm4 8c0 1-1 1-1 1H3s-1 0-1-1 1-4 6-4 6 3 6 4Zm-1-.004c-.001-.246-.154-.986-.832-1.664C11.516 10.68 10.289 10 8 10c-2.29 0-3.516.68-4.168 1.332-.678.678-.83 1.418-.832 1.664h10Z"/>
                                        </svg>
                                        <p>Click para subir foto</p>
                                    </div>
                                    <img id="photoImg" src="" alt="Preview" style="display: none;">
                                <?php endif; ?>
                            </div>
                            <input type="file" name="foto" id="foto" accept="image/*" class="photo-input">
                            <label for="foto" class="btn-upload">
                                <span>📁</span> Cambiar Foto
                            </label>
                            <p style="font-size: 0.85rem; color: #888; margin-top: 10px;">Dejar vacío para mantener la foto actual</p>
                        </div>
                    </div>

                    <!-- Sección: Información Básica -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">ℹ️</span>
                            Información Básica
                        </h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="nombre">Nombre *</label>
                                    <input type="text" name="nombre" id="nombre" required placeholder="Ej: Max, Luna, Rocky..." value="<?php echo htmlspecialchars($mascota['nombre']); ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="especie">Especie *</label>
                                    <select name="especie" id="especie" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="Perro" <?php echo $mascota['especie'] == 'Perro' ? 'selected' : ''; ?>>🐕 Perro</option>
                                        <option value="Gato" <?php echo $mascota['especie'] == 'Gato' ? 'selected' : ''; ?>>🐱 Gato</option>
                                        <option value="Ave" <?php echo $mascota['especie'] == 'Ave' ? 'selected' : ''; ?>>🦜 Ave</option>
                                        <option value="Conejo" <?php echo $mascota['especie'] == 'Conejo' ? 'selected' : ''; ?>>🐰 Conejo</option>
                                        <option value="Hamster" <?php echo $mascota['especie'] == 'Hamster' ? 'selected' : ''; ?>>🐹 Hamster</option>
                                        <option value="Reptil" <?php echo $mascota['especie'] == 'Reptil' ? 'selected' : ''; ?>>🦎 Reptil</option>
                                        <option value="Pez" <?php echo $mascota['especie'] == 'Pez' ? 'selected' : ''; ?>>🐠 Pez</option>
                                        <option value="Otro" <?php echo $mascota['especie'] == 'Otro' ? 'selected' : ''; ?>>🐾 Otro</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="raza">Raza</label>
                                    <input type="text" name="raza" id="raza" placeholder="Ej: Golden Retriever, Persa..." value="<?php echo htmlspecialchars($mascota['raza'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="sexo">Sexo *</label>
                                    <select name="sexo" id="sexo" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="Macho" <?php echo $mascota['sexo'] == 'Macho' ? 'selected' : ''; ?>>♂️ Macho</option>
                                        <option value="Hembra" <?php echo $mascota['sexo'] == 'Hembra' ? 'selected' : ''; ?>>♀️ Hembra</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group-custom">
                                    <label for="edad_anos">Edad (años)</label>
                                    <input type="number" name="edad_anos" id="edad_anos" min="0" max="50" placeholder="0" value="<?php echo $mascota['edad_anos'] ?? ''; ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group-custom">
                                    <label for="edad_meses">Edad (meses)</label>
                                    <input type="number" name="edad_meses" id="edad_meses" min="0" max="11" placeholder="0" value="<?php echo $mascota['edad_meses'] ?? ''; ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group-custom">
                                    <label for="peso">Peso (kg)</label>
                                    <input type="number" name="peso" id="peso" step="0.1" min="0" placeholder="0.0" value="<?php echo $mascota['peso'] ?? ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label for="color">Color/Pelaje</label>
                            <input type="text" name="color" id="color" placeholder="Ej: Negro, Blanco con manchas, Atigrado..." value="<?php echo htmlspecialchars($mascota['color'] ?? ''); ?>">
                        </div>
                    </div>

                    <!-- Sección: Identificación -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">🔖</span>
                            Identificación
                        </h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="microchip">Microchip</label>
                                    <input type="text" name="microchip" id="microchip" placeholder="Número de microchip" value="<?php echo htmlspecialchars($mascota['microchip'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="fecha_nacimiento">Fecha de Nacimiento</label>
                                    <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" value="<?php echo $mascota['fecha_nacimiento'] ?? ''; ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sección: Salud -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">💊</span>
                            Información de Salud
                        </h3>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-check-custom">
                                    <input type="checkbox" name="esterilizado" id="esterilizado" value="1" <?php echo $mascota['esterilizado'] ? 'checked' : ''; ?>>
                                    <label for="esterilizado">Esterilizado/Castrado</label>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-check-custom">
                                    <input type="checkbox" name="vacunado" id="vacunado" value="1" <?php echo $mascota['vacunado'] ? 'checked' : ''; ?>>
                                    <label for="vacunado">Vacunado</label>
                                </div>
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label for="alergias">Alergias</label>
                            <textarea name="alergias" id="alergias" rows="3" placeholder="Describe las alergias conocidas..."><?php echo htmlspecialchars($mascota['alergias'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group-custom">
                            <label for="enfermedades">Enfermedades o Condiciones Médicas</label>
                            <textarea name="enfermedades" id="enfermedades" rows="3" placeholder="Enfermedades crónicas, condiciones especiales..."><?php echo htmlspecialchars($mascota['enfermedades'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group-custom">
                            <label for="medicamentos">Medicamentos Actuales</label>
                            <textarea name="medicamentos" id="medicamentos" rows="3" placeholder="Medicamentos que toma regularmente..."><?php echo htmlspecialchars($mascota['medicamentos'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- Sección: Notas Adicionales -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">📝</span>
                            Notas Adicionales
                        </h3>
                        
                        <div class="form-group-custom">
                            <label for="notas">Observaciones</label>
                            <textarea name="notas" id="notas" rows="4" placeholder="Comportamiento, alimentación especial, etc..."><?php echo htmlspecialchars($mascota['notas'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- Botones de acción -->
                    <div class="form-actions">
                        <a href="mis_mascotas.php" class="btn-cancel">
                            Cancelar
                        </a>
                        <button type="submit" class="btn-submit">
                            <span>💾</span> Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Script para preview de la imagen -->
<script>
document.getElementById('foto').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(event) {
            const photoImg = document.getElementById('photoImg');
            const photoPreview = document.getElementById('photoPreview');
            const placeholder = photoPreview.querySelector('.photo-placeholder');
            
            photoImg.src = event.target.result;
            photoImg.style.display = 'block';
            if (placeholder) {
                placeholder.style.display = 'none';
            }
        }
        reader.readAsDataURL(file);
    }
});
</script>

<?php include("includes/footer.php"); ?>
