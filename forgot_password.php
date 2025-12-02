<?php
// NO incluir auth.php aquí para evitar redirecciones
require_once 'conexion.php';

// Iniciar sesión manualmente
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Importar solo las funciones de seguridad necesarias
if (file_exists('includes/security.php')) {
    require_once 'includes/security.php';
}

$mensaje = '';
$tipo_mensaje = ''; // 'success' o 'error'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Rate limiting
    $ip = $_SERVER['REMOTE_ADDR'];
    if (!RateLimiter::checkLimit("reset_$ip", 3, 600)) {
        $mensaje = 'Demasiados intentos. Intenta nuevamente en 10 minutos.';
        $tipo_mensaje = 'error';
        logSeguridad("Rate limit excedido para recuperación desde IP: $ip", 'WARNING');
    } else {
        $email = sanitizarEntrada($_POST['correo']);
        
        if (empty($email)) {
            $mensaje = 'Por favor ingresa tu correo electrónico';
            $tipo_mensaje = 'error';
        } elseif (!validarEmail($email)) {
            $mensaje = 'Email no válido';
            $tipo_mensaje = 'error';
        } else {
            $database = new Database();
            $conn = $database->getConnection();
            
            if ($conn) {
                // Verificar si el usuario existe
                $stmt = $conn->prepare("SELECT id_usuario, nombre, email FROM Usuario WHERE email = ? AND activo = 1");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 1) {
                    $usuario = $result->fetch_assoc();
                    
                    // Generar token único
                    $token = bin2hex(random_bytes(32));
                    $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));
                    
                    // Guardar token en la base de datos
                    $updateStmt = $conn->prepare("UPDATE Usuario SET reset_token = ?, reset_token_expira = ? WHERE id_usuario = ?");
                    $updateStmt->bind_param("ssi", $token, $expira, $usuario['id_usuario']);
                    
                    if ($updateStmt->execute()) {
                        // Crear enlace de recuperación
                        $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token;
                        
                        // NOTA: Aquí deberías enviar un email real
                        // Por ahora, mostraremos el enlace en pantalla
                        $mensaje = "Se ha generado un enlace de recuperación. En producción, esto se enviaría por email.<br><br>";
                        $mensaje .= "<strong>Enlace temporal (válido por 1 hora):</strong><br>";
                        $mensaje .= "<a href='$reset_link' class='reset-link'>$reset_link</a>";
                        $tipo_mensaje = 'success';
                        
                        // Log de seguridad
                        logSeguridad("Token de recuperación generado para: $email", 'INFO');
                        
                    } else {
                        $mensaje = "Error al procesar la solicitud. Intenta nuevamente.";
                        $tipo_mensaje = 'error';
                    }
                } else {
                    // Por seguridad, mostrar el mismo mensaje aunque el email no exista
                    $mensaje = "Si el correo está registrado, recibirás un enlace de recuperación.";
                    $tipo_mensaje = 'success';
                }
                
                $conn->close();
            } else {
                $mensaje = 'Error de conexión a la base de datos';
                $tipo_mensaje = 'error';
            }
        }
    }
}

// Una sola imagen de fondo fija
$fondoFijo = 'assets/img/fondos/fondo.png';

require_once 'header.php';
?>
<link rel="icon" type="image/x-icon" href="assets/img/logo.png">
<link rel="stylesheet" href="assets/fontawesome/css/all.min.css">

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    background: #f6f5f7;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    overflow: hidden;
    position: relative;
}

.login-bg-fixed {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: -1;
}

.login-bg-fixed img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: none;
}

.auth-wrapper {
    position: relative;
    z-index: 10;
    display: flex;
    justify-content: center;
    align-items: center;
    width: 100%;
    padding: 20px;
}

.forgot-container {
    background-color: #fff;
    border-radius: 15px;
    box-shadow: 0 14px 28px rgba(0,0,0,0.25), 0 10px 10px rgba(0,0,0,0.22);
    width: 500px;
    max-width: 100%;
    padding: 50px 40px;
    text-align: center;
}

.forgot-brand {
    margin-bottom: 30px;
}

.forgot-brand h1 {
    font-family: 'ThickerInline';
    font-size: 58px;
    font-weight: 700;
    margin-bottom: 10px;
}

.flow-text {
    color: #ffffffff;
}

.fitt-text {
    color: #be0000ff;
}

.forgot-brand p {
    color: #666;
    font-size: 16px;
    margin-top: 5px;
}

.forgot-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #ff2600ff 0%, #3f0a0aff 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
}

.forgot-icon i {
    font-size: 36px;
    color: white;
}

.form-title {
    font-weight: 700;
    margin-bottom: 10px;
    color: #333;
    font-size: 28px;
}

.form-subtitle {
    font-size: 14px;
    color: #666;
    margin: 10px 0 30px;
    line-height: 1.6;
}

input[type="email"] {
    background-color: #eee;
    border: none;
    border-radius: 5px;
    padding: 14px 15px;
    margin: 8px 0;
    width: 100%;
    font-size: 14px;
    font-family: inherit;
    transition: background-color 0.3s;
}

input[type="email"]:focus {
    background-color: #e0e0e0;
    outline: none;
}

button[type="submit"] {
    border-radius: 25px;
    border: 1px solid #FF4B2B;
    background: linear-gradient(135deg, #ff0000ff 0%, #420d0dff 100%);
    color: #FFFFFF;
    font-size: 13px;
    font-weight: 700;
    padding: 14px 50px;
    letter-spacing: 1px;
    text-transform: uppercase;
    transition: all 0.3s ease;
    cursor: pointer;
    margin-top: 15px;
    box-shadow: 0 4px 15px rgba(255, 75, 43, 0.3);
    width: 100%;
}

button[type="submit"]:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(255, 75, 43, 0.4);
}

button[type="submit"]:active {
    transform: translateY(0);
}

.error-message {
    background-color: #ffe6e6;
    color: #d32f2f;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 15px;
    font-size: 13px;
    border-left: 4px solid #d32f2f;
    text-align: left;
}

.success-message {
    background-color: #e6ffe6;
    color: #2d862d;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 15px;
    font-size: 13px;
    border-left: 4px solid #2d862d;
    text-align: left;
}

.reset-link {
    color: #FF4B2B;
    word-break: break-all;
    text-decoration: none;
    padding: 10px;
    background: rgba(255, 75, 43, 0.1);
    border-radius: 5px;
    display: inline-block;
    margin-top: 10px;
    transition: all 0.3s;
}

.reset-link:hover {
    background: rgba(255, 75, 43, 0.2);
}

.back-link {
    margin-top: 25px;
    display: inline-block;
}

.back-link a {
    color: #666;
    text-decoration: none;
    font-size: 14px;
    transition: color 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.back-link a:hover {
    color: #FF4B2B;
}

.back-link i {
    font-size: 12px;
}

@media screen and (max-width: 768px) {
    .forgot-container {
        padding: 40px 30px;
    }
    
    .forgot-brand h1 {
        font-size: 36px;
    }
    
    .form-title {
        font-size: 24px;
    }
}

@media screen and (max-width: 480px) {
    .forgot-container {
        padding: 30px 20px;
        border-radius: 0;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    
    button[type="submit"] {
        padding: 12px 35px;
        font-size: 12px;
    }
}
</style>

<main>
    <div class="login-bg-fixed">
        <img src="<?php echo $fondoFijo; ?>" alt="Fondo fitness" id="currentBg">
    </div>

    <div class="auth-wrapper">
        <div class="forgot-container">
            <div class="forgot-brand">
                <h1><span class="flow-text">FLOW</span><span class="fitt-text">FITT</span></h1>
                <p>Tu tienda fitness</p>
            </div>

            <div class="forgot-icon">
                <i class="fa fa-key"></i>
            </div>

            <h2 class="form-title">Recuperar contraseña</h2>
            <p class="form-subtitle">
                Ingresa tu correo electrónico y te enviaremos un enlace para restablecer tu contraseña.
            </p>
            
            <?php if ($mensaje): ?>
            <div class="<?php echo $tipo_mensaje === 'success' ? 'success-message' : 'error-message'; ?>">
                <?php echo $mensaje; ?>
            </div>
            <?php endif; ?>
            
            <form action="forgot_password.php" method="POST" autocomplete="off">
                <input type="email" name="correo" placeholder="Correo electrónico" required
                       value="<?php echo isset($_POST['correo']) ? htmlspecialchars($_POST['correo']) : ''; ?>">
                
                <button type="submit">
                    <i class="fa fa-paper-plane"></i> Enviar enlace
                </button>
            </form>

            <div class="back-link">
                <a href="login.php">
                    <i class="fa fa-arrow-left"></i>
                    Volver al inicio de sesión
                </a>
            </div>
        </div>
    </div>

</main>
<script>    </script>

</body>
</html>