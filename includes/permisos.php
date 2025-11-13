<?php
// Sistema de permisos y roles - MISKY

/**
 * Verifica si el usuario tiene un permiso específico
 */
function tienePermiso($modulo, $accion) {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    try {
        $conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
        $stmt = $conn->prepare("
            SELECT r.permisos 
            FROM usuarios u 
            JOIN roles r ON u.rol_id = r.id 
            WHERE u.id = :user_id AND r.activo = TRUE
        ");
        $stmt->execute([':user_id' => $_SESSION['user_id']]);
        $permisos = $stmt->fetchColumn();
        
        if (!$permisos) {
            return false;
        }
        
        $permisos_array = json_decode($permisos, true);
        
        if (!isset($permisos_array[$modulo])) {
            return false;
        }
        
        return in_array($accion, $permisos_array[$modulo]);
        
    } catch(PDOException $e) {
        return false;
    }
}

/**
 * Verifica si el usuario tiene un rol específico
 */
function tieneRol($nombre_rol) {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    try {
        $conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
        $stmt = $conn->prepare("
            SELECT r.nombre 
            FROM usuarios u 
            JOIN roles r ON u.rol_id = r.id 
            WHERE u.id = :user_id
        ");
        $stmt->execute([':user_id' => $_SESSION['user_id']]);
        $rol = $stmt->fetchColumn();
        
        return $rol === $nombre_rol;
        
    } catch(PDOException $e) {
        return false;
    }
}

/**
 * Obtiene el rol del usuario actual
 */
function obtenerRolUsuario() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    try {
        $conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
        $stmt = $conn->prepare("
            SELECT r.* 
            FROM usuarios u 
            JOIN roles r ON u.rol_id = r.id 
            WHERE u.id = :user_id
        ");
        $stmt->execute([':user_id' => $_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch(PDOException $e) {
        return null;
    }
}

/**
 * Verifica si el usuario es admin
 */
function esAdmin() {
    return tieneRol('admin');
}

/**
 * Verifica si el usuario es veterinario
 */
function esVeterinario() {
    return tieneRol('veterinario') || tieneRol('admin');
}

/**
 * Redirige si no tiene permiso
 */
function requierePermiso($modulo, $accion, $redirect = 'index.php') {
    if (!tienePermiso($modulo, $accion)) {
        $_SESSION['error'] = "No tienes permisos para realizar esta acción";
        header("Location: $redirect");
        exit();
    }
}

/**
 * Redirige si no tiene el rol especificado
 */
function requiereRol($nombre_rol, $redirect = 'index.php') {
    if (!tieneRol($nombre_rol)) {
        $_SESSION['error'] = "No tienes permisos para acceder a esta sección";
        header("Location: $redirect");
        exit();
    }
}

/**
 * Obtiene todos los roles activos
 */
function obtenerRoles() {
    try {
        $conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
        $stmt = $conn->prepare("SELECT * FROM roles WHERE activo = TRUE ORDER BY es_sistema DESC, nombre");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        return [];
    }
}

/**
 * Registra un cambio de rol en auditoría
 */
function registrarCambioRol($usuario_id, $rol_anterior_id, $rol_nuevo_id, $motivo = '') {
    try {
        $conn = new PDO("mysql:host=localhost;dbname=misky_vet", "root", "");
        $stmt = $conn->prepare("
            INSERT INTO auditoria_roles (usuario_id, rol_anterior_id, rol_nuevo_id, cambiado_por, motivo)
            VALUES (:usuario_id, :rol_anterior_id, :rol_nuevo_id, :cambiado_por, :motivo)
        ");
        $stmt->execute([
            ':usuario_id' => $usuario_id,
            ':rol_anterior_id' => $rol_anterior_id,
            ':rol_nuevo_id' => $rol_nuevo_id,
            ':cambiado_por' => $_SESSION['user_id'],
            ':motivo' => $motivo
        ]);
        return true;
    } catch(PDOException $e) {
        return false;
    }
}

/**
 * Obtiene el nombre display del rol
 */
function getNombreRol() {
    $rol = obtenerRolUsuario();
    return $rol ? $rol['nombre_display'] : 'Usuario';
}

/**
 * Obtiene el icono del rol
 */
function getIconoRol() {
    $rol = obtenerRolUsuario();
    return $rol ? $rol['icono'] : '👤';
}

/**
 * Obtiene el color del rol
 */
function getColorRol() {
    $rol = obtenerRolUsuario();
    return $rol ? $rol['color'] : '#4ec9b0';
}
?>
