<?php 
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MISKY - IA Veterinaria</title>
    <link rel="stylesheet" href="css/login.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <!-- Logo y título -->
            <div class="logo-section">
                <h1 class="brand-name">MISKY</h1>
                <div class="logo-icon">
                    <svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
                        <!-- Paw print -->
                        <ellipse cx="70" cy="80" rx="25" ry="35" fill="#5a9b8e" transform="rotate(-20 70 80)"/>
                        <ellipse cx="100" cy="70" rx="25" ry="35" fill="#5a9b8e"/>
                        <ellipse cx="130" cy="80" rx="25" ry="35" fill="#5a9b8e" transform="rotate(20 130 80)"/>
                        <ellipse cx="100" cy="130" rx="35" ry="25" fill="#5a9b8e"/>
                        
                        <!-- Tech tree inside paw -->
                        <g transform="translate(100, 130)">
                            <circle cx="0" cy="10" r="4" fill="#2d2d2d"/>
                            <line x1="0" y1="10" x2="0" y2="-5" stroke="#2d2d2d" stroke-width="3"/>
                            
                            <circle cx="-12" cy="-5" r="4" fill="#2d2d2d"/>
                            <line x1="0" y1="-5" x2="-12" y2="-5" stroke="#2d2d2d" stroke-width="3"/>
                            
                            <circle cx="12" cy="-5" r="4" fill="#2d2d2d"/>
                            <line x1="0" y1="-5" x2="12" y2="-5" stroke="#2d2d2d" stroke-width="3"/>
                            
                            <circle cx="0" cy="-20" r="4" fill="#2d2d2d"/>
                            <line x1="0" y1="-5" x2="0" y2="-20" stroke="#2d2d2d" stroke-width="3"/>
                            
                            <rect x="-3" y="-8" width="6" height="6" fill="#2d2d2d"/>
                            <rect x="-15" y="0" width="6" height="6" fill="#2d2d2d"/>
                            <rect x="9" y="0" width="6" height="6" fill="#2d2d2d"/>
                        </g>
                    </svg>
                </div>
            </div>

            <?php if(isset($_SESSION['error'])): ?>
                <div style="background: #ff6b6b; color: white; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
                    <?php 
                    echo htmlspecialchars($_SESSION['error']); 
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['success'])): ?>
                <div style="background: #4ec9b0; color: white; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
                    <?php 
                    echo htmlspecialchars($_SESSION['success']); 
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if(isset($_GET['eliminado'])): ?>
                <div style="background: #ffd93d; color: #2d2d2d; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-weight: 600;">
                    👋 Tu cuenta ha sido eliminada. ¡Hasta pronto!
                </div>
            <?php endif; ?>

            <!-- Formulario de login -->
            <form action="login_process.php" method="POST" class="login-form">
                <div class="form-group">
                    <input type="text" name="username" id="username" required>
                    <label for="username">Usuario</label>
                </div>
                
                <div class="form-group">
                    <input type="password" name="password" id="password" required>
                    <label for="password">Contraseña</label>
                </div>

                <button type="submit" class="btn-login">INICIAR SESIÓN</button>
            </form>

            <!-- Link de registro -->
            <div class="register-section">
                <a href="register.php" class="register-link">
                    <span>REGISTRARSE</span>
                </a>
                <p class="already-account">¿YA TIENES UNA CUENTA?</p>
            </div>

            <!-- Footer -->
            <div class="footer-brand">
                <div class="adalo-badge">
                    <span class="badge-icon">🐾</span>
                    <span class="badge-text">POWERED BY MISKY AI</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
