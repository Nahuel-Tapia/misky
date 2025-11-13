<?php 
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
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
                    <span class="icon">🐾</span>
                    Registrar Nueva Mascota
                </h1>
                <p class="page-subtitle">Completa la información de tu compañero peludo</p>
            </div>

            <!-- Formulario -->
            <div class="form-card">
                <form action="mascotas_process.php" method="POST" enctype="multipart/form-data" id="formMascota">
                    
                    <!-- Sección: Foto de perfil -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">📸</span>
                            Foto de Perfil
                        </h3>
                        
                        <div class="photo-upload-container">
                            <div class="photo-preview" id="photoPreview">
                                <div class="photo-placeholder">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" fill="currentColor" viewBox="0 0 16 16">
                                        <path d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm2-3a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm4 8c0 1-1 1-1 1H3s-1 0-1-1 1-4 6-4 6 3 6 4Zm-1-.004c-.001-.246-.154-.986-.832-1.664C11.516 10.68 10.289 10 8 10c-2.29 0-3.516.68-4.168 1.332-.678.678-.83 1.418-.832 1.664h10Z"/>
                                    </svg>
                                    <p>Click para subir foto</p>
                                </div>
                                <img id="photoImg" src="" alt="Preview" style="display: none;">
                            </div>
                            <input type="file" name="foto" id="foto" accept="image/*" class="photo-input">
                            <label for="foto" class="btn-upload">
                                <span>📁</span> Seleccionar Foto
                            </label>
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
                                    <input type="text" name="nombre" id="nombre" required placeholder="Ej: Max, Luna, Rocky...">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="especie">Especie *</label>
                                    <select name="especie" id="especie" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="Perro">🐕 Perro</option>
                                        <option value="Gato">🐱 Gato</option>
                                        <option value="Ave">🦜 Ave</option>
                                        <option value="Conejo">🐰 Conejo</option>
                                        <option value="Hamster">🐹 Hamster</option>
                                        <option value="Reptil">🦎 Reptil</option>
                                        <option value="Pez">🐠 Pez</option>
                                        <option value="Otro">🐾 Otro</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="raza">Raza</label>
                                    <input type="text" name="raza" id="raza" placeholder="Ej: Golden Retriever, Persa...">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="sexo">Sexo *</label>
                                    <select name="sexo" id="sexo" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="Macho">♂️ Macho</option>
                                        <option value="Hembra">♀️ Hembra</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="color">Color/Patrón</label>
                                    <input type="text" name="color" id="color" placeholder="Ej: Marrón, Blanco con manchas...">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="microchip">Microchip (Opcional)</label>
                                    <input type="text" name="microchip" id="microchip" placeholder="Número de microchip">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sección: Edad y Peso -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">📊</span>
                            Edad y Peso
                        </h3>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group-custom">
                                    <label for="fecha_nacimiento">Fecha de Nacimiento</label>
                                    <input type="date" name="fecha_nacimiento" id="fecha_nacimiento">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group-custom">
                                    <label for="edad_anos">Años</label>
                                    <input type="number" name="edad_anos" id="edad_anos" min="0" max="50" placeholder="0">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group-custom">
                                    <label for="edad_meses">Meses</label>
                                    <input type="number" name="edad_meses" id="edad_meses" min="0" max="11" placeholder="0">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="peso">Peso (kg)</label>
                                    <input type="number" name="peso" id="peso" step="0.1" min="0" max="200" placeholder="Ej: 5.5">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="esterilizado">¿Esterilizado/a?</label>
                                    <select name="esterilizado" id="esterilizado">
                                        <option value="0">No</option>
                                        <option value="1">Sí</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sección: Información Médica -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <span class="section-icon">🏥</span>
                            Información Médica
                        </h3>
                        
                        <div class="form-group-custom">
                            <label for="alergias">Alergias</label>
                            <textarea name="alergias" id="alergias" rows="3" placeholder="Ej: Alérgico al pollo, intolerancia a ciertos medicamentos..."></textarea>
                        </div>

                        <div class="form-group-custom">
                            <label for="enfermedades_previas">Enfermedades Previas</label>
                            <textarea name="enfermedades_previas" id="enfermedades_previas" rows="3" placeholder="Ej: Displasia de cadera, problemas cardíacos..."></textarea>
                        </div>

                        <div class="form-group-custom">
                            <label for="observaciones">Observaciones Adicionales</label>
                            <textarea name="observaciones" id="observaciones" rows="3" placeholder="Cualquier información adicional relevante..."></textarea>
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="form-actions">
                        <button type="button" onclick="window.location.href='mis_mascotas.php'" class="btn-secondary">
                            ← Cancelar
                        </button>
                        <button type="submit" class="btn-primary">
                            ✓ Guardar Mascota
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Preview de la foto
document.getElementById('foto').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.querySelector('.photo-placeholder').style.display = 'none';
            document.getElementById('photoImg').src = e.target.result;
            document.getElementById('photoImg').style.display = 'block';
        }
        reader.readAsDataURL(file);
    }
});

// Calcular edad desde fecha de nacimiento
document.getElementById('fecha_nacimiento').addEventListener('change', function() {
    const fechaNac = new Date(this.value);
    const hoy = new Date();
    let anos = hoy.getFullYear() - fechaNac.getFullYear();
    let meses = hoy.getMonth() - fechaNac.getMonth();
    
    if (meses < 0) {
        anos--;
        meses += 12;
    }
    
    document.getElementById('edad_anos').value = anos;
    document.getElementById('edad_meses').value = meses;
});
</script>

<?php include("includes/footer.php"); ?>
