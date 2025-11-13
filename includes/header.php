<?php 
if (!isset($_SESSION)) {
    session_start();
}
if (file_exists(__DIR__ . '/permisos.php')) {
    require_once __DIR__ . '/permisos.php';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>MISKY - IA Veterinaria</title>
 <!-- Bootstrap CSS -->
 <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css" integrity="sha384-Vkoo8x4CGsO3+Hhxv8T/Q5PaXtkKtu6ug5TOeNV6gBiFeWPGFN9MuhOf23Q9Ifjh" crossorigin="anonymous">
 <style>
   .navbar-brand {
     font-weight: 700;
     letter-spacing: 3px;
     color: #4ec9b0 !important;
   }
   .bg-dark {
     background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%) !important;
   }
   .nav-link {
     transition: color 0.3s ease;
   }
   .nav-link:hover {
     color: #4ec9b0 !important;
   }
 </style>
</head>

<body>
<!-- Bootstrap nav -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <a class="navbar-brand" href="index.php">🐾 MISKY</a>
  <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
    <span class="navbar-toggler-icon"></span>
  </button>

  <div class="collapse navbar-collapse" id="navbarSupportedContent">
    <ul class="navbar-nav ml-auto">
      <li class="nav-item active">
        <a class="nav-link" href="index.php">🏠 Inicio <span class="sr-only">(current)</span></a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="mis_mascotas.php">🐾 Mis Mascotas</a>
      </li>
      <?php if(isset($_SESSION['username'])): ?>
        <?php
        // Obtener información del rol usando el sistema de permisos
        $es_veterinario = function_exists('esVeterinario') ? esVeterinario() : false;
        $es_admin = function_exists('esAdmin') ? esAdmin() : false;
        $color_rol = function_exists('getColorRol') ? getColorRol() : '#4ec9b0';
        $icono_rol = function_exists('getIconoRol') ? getIconoRol() : '👤';
        $nombre_rol = function_exists('getNombreRol') ? getNombreRol() : 'Usuario';
        ?>
        
        <?php if($es_veterinario || $es_admin): ?>
          <li class="nav-item">
            <a class="nav-link" href="consultas_medicas.php">👨‍⚕️ Gestión Consultas</a>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link" href="historial.php">📋 Mi Historial</a>
          </li>
        <?php endif; ?>
        
        <?php if(function_exists('tienePermiso') && tienePermiso('roles', 'ver')): ?>
          <li class="nav-item">
            <a class="nav-link" href="roles.php">👑 Roles</a>
          </li>
        <?php endif; ?>
        
        <li class="nav-item">
          <a class="nav-link" href="mi_perfil.php">👤 Mi Perfil</a>
        </li>
        <li class="nav-item">
          <span class="nav-link" style="color: <?php echo htmlspecialchars($color_rol); ?>;">
            <?php echo $icono_rol; ?>
            Hola, <?php echo htmlspecialchars($_SESSION['username']); ?>
          </span>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="logout.php" style="color: #ff6b6b;">🚪 Cerrar Sesión</a>
        </li>
      <?php endif; ?>
    </ul>                 
  </div>
</nav>
