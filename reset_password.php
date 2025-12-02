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

// Funciones auxiliares si no están disponibles
if (!function_exists('sanitizarEntrada')) {
    function sanitizarEntrada($data) {
        return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8',);
    }
}

if (!function_exists('logSeguridad')) {
    function logSeguridad($mensaje, $nivel = 'INFO') {
        error_log("[$nivel] $mensaje");
    }
}

$error = '';
$success = '';
$token_valido = false;
$token = '';

// Verificar token en GET
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = sanitizarEntrada($_GET['token']);
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        // Verificar que el token sea válido y no haya expirado
        $stmt = $conn->prepare("SELECT id_usuario, nombre, email FROM Usuario WHERE reset_token = ? AND reset_token_expira > NOW() AND activo = 1");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $token_valido = true;
            $usuario = $result->fetch_assoc();
        } else {
            $error = 'El enlace de recuperación es inválido o ha expirado. Solicita uno nuevo.';
        }
        
        $conn->close();
    }
}

// Procesar formulario de nueva contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['token'])) {
    $token = sanitizarEntrada($_POST['token']);
    $nueva_password = $_POST['nueva_contrasena'];
    $confirmar_password = $_POST['confirmar_contrasena'];
    
    if (empty($nueva_password) || empty($confirmar_password)) {
        $error = 'Todos los campos son obligatorios';
    } elseif (strlen($nueva_password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } elseif ($nueva_password !== $confirmar_password) {
        $error = 'Las contraseñas no coinciden';
    } else {
        $database = new Database();
        $conn = $database->getConnection();
        
        if ($conn) {
            // Verificar token nuevamente
            $stmt = $conn->prepare("SELECT id_usuario, email, nombre FROM Usuario WHERE reset_token = ? AND reset_token_expira > NOW() AND activo = 1");
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $usuario = $result->fetch_assoc();
                
                // Hashear nueva contraseña
                $password_hash = password_hash($nueva_password, PASSWORD_DEFAULT);
                
                // Actualizar contraseña y limpiar token
                $updateStmt = $conn->prepare("UPDATE Usuario SET contrasena = ?, reset_token = NULL, reset_token_expira = NULL WHERE id_usuario = ?");
                $updateStmt->bind_param("si", $password_hash, $usuario['id_usuario']);
                
                if ($updateStmt->execute()) {
                    $success = '¡Contraseña actualizada correctamente! Redirigiendo al inicio de sesión...';
                    logSeguridad("Contraseña restablecida para: " . $usuario['email'], 'INFO');
                    
                    // Redirigir después de 3 segundos
                    header("refresh:3;url=login.php");
                } else {
                    $error = 'Error al actualizar la contraseña. Intenta nuevamente.';
                }
            } else {
                $error = 'El enlace de recuperación es inválido o ha expirado.';
            }
            
            $conn->close();
        } else {
            $error = 'Error de conexión a la base de datos';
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

.reset-container {
    background-color: #fff;
    border-radius: 15px;
    box-shadow: 0 14px 28px rgba(0,0,0,0.25), 0 10px 10px rgba(0,0,0,0.22);
    width: 500px;
    max-width: 100%;
    padding: 50px 40px;
    text-align: center;
}

.reset-brand {
    margin-bottom: 30px;
}

.reset-brand h1 {
    font-family: 'ThickerInline';
    font-size: 58px;
    font-weight: 700;
    margin-bottom: 10px;
}

.flow-text {
    color: #ffffffff;
}

.fitt-text {
    color: #b80000ff;
}

.reset-brand p {
    color: #666;
    font-size: 16px;
    margin-top: 5px;
}

.reset-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #ff0000ff 0%, #4d0f0fff 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
}

.reset-icon i {
    font-size: 36px;
    color: white;
}

.reset-icon.success {
    background: linear-gradient(135deg, #2d862d 0%, #4caf50 100%);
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

.user-greeting {
    background: linear-gradient(135deg, rgba(255, 75, 43, 0.1) 0%, rgba(255, 65, 108, 0.1) 100%);
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 25px;
    border-left: 4px solid #FF4B2B;
}

.user-greeting strong {
    color: #FF4B2B;
}

input[type="password"] {
    background-color: #eee;
    border: none;
    border-radius: 5px;
    padding: 14px 15px;
    padding-right: 45px;
    margin: 8px 0;
    width: 100%;
    font-size: 14px;
    font-family: inherit;
    transition: background-color 0.3s;
}

input[type="password"]:focus {
    background-color: #e0e0e0;
    outline: none;
}

.password-field {
    position: relative;
    width: 100%;
    margin: 8px 0;
}

.password-field input {
    margin: 0;
}

.password-field .toggle-password {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #666;
    cursor: pointer;
    padding: 8px;
    transition: color 0.3s;
}

.password-field .toggle-password:hover {
    color: #FF4B2B;
}

button[type="submit"] {
    border-radius: 25px;
    border: 1px solid #FF4B2B;
    background: linear-gradient(135deg, #ff0000ff 0%, #550e0eff 100%);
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
    display: flex;
    align-items: center;
    gap: 10px;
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
    display: flex;
    align-items: center;
    gap: 10px;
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

.request-new-link {
    margin-top: 20px;
}

.request-new-link a {
    color: #FF4B2B;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    transition: color 0.3s;
}

.request-new-link a:hover {
    color: #ff3311;
}

@media screen and (max-width: 768px) {
    .reset-container {
        padding: 40px 30px;
    }
    
    .reset-brand h1 {
        font-size: 36px;
    }
    
    .form-title {
        font-size: 24px;
    }
}

@media screen and (max-width: 480px) {
    .reset-container {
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
        <div class="reset-container">
            <div class="reset-brand">
                <h1><span class="flow-text">FLOW</span><span class="fitt-text">FITT</span></h1>
                <p>Tu tienda fitness</p>
            </div>

            <?php if ($success): ?>
                <div class="reset-icon success">
                    <i class="fa fa-check"></i>
                </div>
                <h2 class="form-title">¡Listo!</h2>
                <div class="success-message">
                    <i class="fa fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php elseif (!$token_valido): ?>
                <div class="reset-icon">
                    <i class="fa fa-exclamation-triangle"></i>
                </div>
                <h2 class="form-title">Enlace Inválido</h2>
                <?php if ($error): ?>
                <div class="error-message">
                    <i class="fa fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
                <?php endif; ?>
                <div class="request-new-link">
                    <a href="forgot_password.php">
                        <i class="fa fa-redo"></i> Solicitar nuevo enlace de recuperación
                    </a>
                </div>
            <?php else: ?>
                <div class="reset-icon">
                    <i class="fa fa-lock"></i>
                </div>
                <h2 class="form-title">Nueva Contraseña</h2>
                
                <div class="user-greeting">
                    Hola <strong><?php echo htmlspecialchars($usuario['nombre']); ?></strong>, ingresa tu nueva contraseña
                </div>
                
                <?php if ($error): ?>
                <div class="error-message">
                    <i class="fa fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
                <?php endif; ?>
                
                <form action="reset_password.php" method="POST" autocomplete="off">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    
                    <div class="password-field">
                        <input type="password" id="newPassword" name="nueva_contrasena" placeholder="Nueva contraseña (mín. 6 caracteres)" required>
                        <button type="button" class="toggle-password" data-target="newPassword">
                            <i class="fa fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    
                    <div class="password-field">
                        <input type="password" id="confirmPassword" name="confirmar_contrasena" placeholder="Confirmar contraseña" required>
                        <button type="button" class="toggle-password" data-target="confirmPassword">
                            <i class="fa fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    
                    <button type="submit">
                        <i class="fa fa-check"></i> Restablecer Contraseña
                    </button>
                </form>
            <?php endif; ?>

            <div class="back-link">
                <a href="login.php">
                    <i class="fa fa-arrow-left"></i>
                    Volver al inicio de sesión
                </a>
            </div>
        </div>
    </div>
</main>

<script>
// Toggle password visibility
document.querySelectorAll('.toggle-password').forEach(button => {
    button.addEventListener('click', function() {
        const targetId = this.getAttribute('data-target');
        const passwordInput = document.getElementById(targetId);
        const icon = this.querySelector('i');
        const type = passwordInput.type === 'password' ? 'text' : 'password';
        
        passwordInput.type = type;
        
        if (type === 'password') {
            icon.className = 'fa fa-eye';
        } else {
            icon.className = 'fa fa-eye-slash';
        }
    });
});
</script>

</body>
</html>