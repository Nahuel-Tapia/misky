<?php 
session_start();
require_once 'includes/permisos.php';

// Verificar autenticación y permisos
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

requiereRol('admin', 'index.php');

// Conexión a la base de datos
$conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Modo edición
$edit_mode = isset($_GET['id']) && !empty($_GET['id']);
$rol_data = null;

if ($edit_mode) {
    $stmt = $conn->prepare("SELECT * FROM roles WHERE id = :id");
    $stmt->execute([':id' => $_GET['id']]);
    $rol_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$rol_data) {
        $_SESSION['error'] = "Rol no encontrado";
        header("Location: roles.php");
        exit();
    }
    
    $permisos_actuales = json_decode($rol_data['permisos'], true);
}

// Definir módulos y acciones disponibles
$modulos_disponibles = [
    'usuarios' => [
        'nombre' => 'Usuarios',
        'icono' => '👥',
        'acciones' => ['ver', 'crear', 'editar', 'eliminar']
    ],
    'mascotas' => [
        'nombre' => 'Mascotas',
        'icono' => '🐾',
        'acciones' => ['ver', 'crear', 'editar', 'eliminar']
    ],
    'consultas' => [
        'nombre' => 'Consultas Médicas',
        'icono' => '🏥',
        'acciones' => ['ver', 'crear', 'editar', 'eliminar']
    ],
    'roles' => [
        'nombre' => 'Roles y Permisos',
        'icono' => '👑',
        'acciones' => ['ver', 'crear', 'editar', 'eliminar']
    ],
    'reportes' => [
        'nombre' => 'Reportes',
        'icono' => '📊',
        'acciones' => ['ver', 'exportar']
    ]
];

include 'includes/header.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_mode ? 'Editar' : 'Nuevo'; ?> Rol - MISKY</title>
    <link rel="stylesheet" href="css/perfil.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        .form-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .permisos-grid {
            display: grid;
            gap: 20px;
        }
        
        .modulo-card {
            background: #1a1a1a;
            padding: 20px;
            border-radius: 10px;
            border-left: 3px solid #4ec9b0;
        }
        
        .modulo-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
        }
        
        .modulo-icon {
            font-size: 24px;
        }
        
        .modulo-name {
            font-size: 18px;
            font-weight: 600;
            color: #4ec9b0;
        }
        
        .acciones-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            margin-top: 10px;
        }
        
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px;
            background: #2d2d2d;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .checkbox-item:hover {
            background: #3a3a3a;
        }
        
        .checkbox-item input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .checkbox-item label {
            color: #ddd;
            cursor: pointer;
            font-size: 14px;
            margin: 0;
        }
        
        .color-picker-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(60px, 1fr));
            gap: 10px;
        }
        
        .color-option {
            position: relative;
        }
        
        .color-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }
        
        .color-option label {
            display: block;
            width: 100%;
            height: 50px;
            border-radius: 8px;
            cursor: pointer;
            border: 3px solid transparent;
            transition: all 0.3s ease;
        }
        
        .color-option input[type="radio"]:checked + label {
            border-color: white;
            transform: scale(1.1);
        }
        
        .icon-picker-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(60px, 1fr));
            gap: 10px;
        }
        
        .icon-option {
            position: relative;
        }
        
        .icon-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }
        
        .icon-option label {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 60px;
            background: #2d2d2d;
            border-radius: 8px;
            cursor: pointer;
            font-size: 32px;
            border: 3px solid transparent;
            transition: all 0.3s ease;
        }
        
        .icon-option input[type="radio"]:checked + label {
            border-color: #4ec9b0;
            background: #1a1a1a;
            transform: scale(1.1);
        }
        
        .warning-box {
            background: rgba(255, 217, 61, 0.1);
            border-left: 4px solid #ffd93d;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .warning-box p {
            color: #ffd93d;
            margin: 0;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <div class="profile-header">
            <h1><?php echo $edit_mode ? '✏️ Editar' : '➕ Nuevo'; ?> Rol</h1>
            <p>Define el nombre, permisos y apariencia del rol</p>
        </div>

        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?php 
                echo htmlspecialchars($_SESSION['error']); 
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <?php if($edit_mode && $rol_data['es_sistema']): ?>
            <div class="warning-box">
                <p>⚠️ Este es un rol del sistema. Puedes modificar permisos pero no eliminar el rol.</p>
            </div>
        <?php endif; ?>

        <form action="rol_process.php" method="POST" class="edit-form">
            <?php if($edit_mode): ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="rol_id" value="<?php echo $rol_data['id']; ?>">
            <?php else: ?>
                <input type="hidden" name="action" value="create">
            <?php endif; ?>

            <!-- Información básica -->
            <div class="form-section">
                <h3>📝 Información Básica</h3>
                
                <div class="form-group">
                    <label for="nombre">Identificador del Rol (interno) *</label>
                    <input type="text" name="nombre" id="nombre" required 
                           value="<?php echo $edit_mode ? htmlspecialchars($rol_data['nombre']) : ''; ?>"
                           pattern="[a-z_]+" 
                           <?php echo ($edit_mode && $rol_data['es_sistema']) ? 'readonly' : ''; ?>
                           placeholder="ej: asistente, recepcionista">
                    <small>Solo letras minúsculas y guiones bajos. Este nombre se usa internamente.</small>
                </div>

                <div class="form-group">
                    <label for="nombre_display">Nombre para Mostrar *</label>
                    <input type="text" name="nombre_display" id="nombre_display" required
                           value="<?php echo $edit_mode ? htmlspecialchars($rol_data['nombre_display']) : ''; ?>"
                           placeholder="ej: Asistente Veterinario">
                    <small>Este es el nombre que verán los usuarios.</small>
                </div>

                <div class="form-group">
                    <label for="descripcion">Descripción</label>
                    <textarea name="descripcion" id="descripcion" rows="3" 
                              placeholder="Describe las responsabilidades de este rol..."><?php echo $edit_mode ? htmlspecialchars($rol_data['descripcion']) : ''; ?></textarea>
                </div>
            </div>

            <!-- Permisos -->
            <div class="form-section">
                <h3>🔐 Permisos del Rol</h3>
                <p style="color: #aaa; margin-bottom: 20px;">Selecciona las acciones que este rol puede realizar en cada módulo.</p>
                
                <div class="permisos-grid">
                    <?php foreach($modulos_disponibles as $modulo_id => $modulo): ?>
                        <div class="modulo-card">
                            <div class="modulo-header">
                                <span class="modulo-icon"><?php echo $modulo['icono']; ?></span>
                                <span class="modulo-name"><?php echo $modulo['nombre']; ?></span>
                            </div>
                            <div class="acciones-grid">
                                <?php foreach($modulo['acciones'] as $accion): ?>
                                    <div class="checkbox-item">
                                        <input type="checkbox" 
                                               name="permisos[<?php echo $modulo_id; ?>][]" 
                                               value="<?php echo $accion; ?>"
                                               id="<?php echo $modulo_id . '_' . $accion; ?>"
                                               <?php 
                                               if($edit_mode && isset($permisos_actuales[$modulo_id]) && in_array($accion, $permisos_actuales[$modulo_id])) {
                                                   echo 'checked';
                                               }
                                               ?>>
                                        <label for="<?php echo $modulo_id . '_' . $accion; ?>">
                                            <?php 
                                            $iconos = [
                                                'ver' => '👁️',
                                                'crear' => '➕',
                                                'editar' => '✏️',
                                                'eliminar' => '🗑️',
                                                'exportar' => '📥'
                                            ];
                                            echo $iconos[$accion] . ' ' . ucfirst($accion);
                                            ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Apariencia -->
            <div class="form-section">
                <h3>🎨 Apariencia</h3>
                
                <div class="form-group">
                    <label>Color del Rol</label>
                    <div class="color-picker-group">
                        <?php 
                        $colores = [
                            '#4ec9b0' => 'Teal',
                            '#74c0fc' => 'Azul',
                            '#ffd93d' => 'Amarillo',
                            '#ff6b6b' => 'Rojo',
                            '#51cf66' => 'Verde',
                            '#ffa94d' => 'Naranja',
                            '#b197fc' => 'Púrpura',
                            '#ff8787' => 'Rosa'
                        ];
                        foreach($colores as $color => $nombre):
                        ?>
                            <div class="color-option">
                                <input type="radio" name="color" value="<?php echo $color; ?>" 
                                       id="color_<?php echo str_replace('#', '', $color); ?>"
                                       <?php echo (!$edit_mode && $color == '#4ec9b0') || ($edit_mode && $rol_data['color'] == $color) ? 'checked' : ''; ?>>
                                <label for="color_<?php echo str_replace('#', '', $color); ?>" 
                                       style="background: <?php echo $color; ?>" 
                                       title="<?php echo $nombre; ?>"></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label>Icono del Rol</label>
                    <div class="icon-picker-group">
                        <?php 
                        $iconos = ['👤', '👨‍⚕️', '👑', '🏥', '🐾', '📋', '⚕️', '🩺', '💼', '👔', '🎓', '⭐'];
                        foreach($iconos as $icono):
                        ?>
                            <div class="icon-option">
                                <input type="radio" name="icono" value="<?php echo $icono; ?>" 
                                       id="icon_<?php echo bin2hex($icono); ?>"
                                       <?php echo (!$edit_mode && $icono == '👤') || ($edit_mode && $rol_data['icono'] == $icono) ? 'checked' : ''; ?>>
                                <label for="icon_<?php echo bin2hex($icono); ?>"><?php echo $icono; ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Botones -->
            <div class="form-buttons">
                <button type="submit" class="btn-profile">
                    <?php echo $edit_mode ? '💾 Guardar Cambios' : '➕ Crear Rol'; ?>
                </button>
                <a href="roles.php" class="btn-profile btn-secondary">❌ Cancelar</a>
            </div>
        </form>
    </div>

<?php include 'includes/footer.php'; ?>
</body>
</html>
