<?php
require_once 'conexion.php';
require_once 'auth.php';
$error_login = '';
$error_register = '';
$success_register = '';
$show_register = false;

// Si el usuario YA está logueado, redirigir a index
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Procesar LOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $ip = $_SERVER['REMOTE_ADDR'];
    if (!RateLimiter::checkLimit("login_$ip", 5, 300)) {
        $error_login = 'Demasiados intentos de login. Intenta nuevamente en 5 minutos.';
        logSeguridad("Rate limit excedido para IP: $ip", 'WARNING');
    } else {
        $email = sanitizarEntrada($_POST['correo']);
        $password = $_POST['contrasena'];
        
        if (empty($email) || empty($password)) {
            $error_login = 'Todos los campos son obligatorios';
        } elseif (!validarEmail($email)) {
            $error_login = 'Email no válido';
        } else {
            $database = new Database();
            $conn = $database->getConnection();
            
            if ($conn) {
                $stmt = $conn->prepare("SELECT id_usuario, nombre, apellido, contrasena, username FROM Usuario WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 1) {
                    $usuario = $result->fetch_assoc();
                    
                    if (password_verify($password, $usuario['contrasena'])) {
                        session_regenerate_id(true);
                        
                        $_SESSION['user_id'] = $usuario['id_usuario'];
                        $_SESSION['user_name'] = $usuario['nombre'];
                        $_SESSION['user_lastname'] = $usuario['apellido'];
                        $_SESSION['user_email'] = $email;
                        $_SESSION['user_username'] = $usuario['username'];
                        $_SESSION['es_dueño'] = 0;
                        $_SESSION['login_time'] = time();
                        $_SESSION['last_activity'] = time();
                        
                        $updateStmt = $conn->prepare("UPDATE Usuario SET ultimo_login = NOW() WHERE id_usuario = ?");
                        $updateStmt->bind_param("i", $usuario['id_usuario']);
                        $updateResult = $updateStmt->execute();
                        
                        if (!$updateResult) {
                            error_log("Error al actualizar ultimo_login para usuario ID: " . $usuario['id_usuario'] . " - " . $conn->error);
                        }
                        
                        header("Location: index.php");
                        exit;
                    } else {
                        $error_login = 'Contraseña incorrecta';
                    }
                } else {
                    $error_login = 'Usuario no encontrado';
                }
                $conn->close();
            } else {
                $error_login = 'Error de conexión a la base de datos';
            }
        }
    }
}

// Procesar REGISTRO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $show_register = true;
    
    $nombre = sanitizarEntrada($_POST['nombre']);
    $apellido = sanitizarEntrada($_POST['apellido']);
    $username = sanitizarEntrada($_POST['username']);
    $email = sanitizarEntrada($_POST['email']);
    $password = $_POST['contrasena'];
    $confirm_password = $_POST['confirmar_contrasena'];
    
    // VALIDACIONES ESTRICTAS SEGÚN LÍMITES DE BD
    if (empty($nombre) || empty($apellido) || empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_register = 'Todos los campos son obligatorios';
    } elseif (strlen($nombre) > 25) {
        $error_register = 'El nombre no puede superar los 25 caracteres';
    } elseif (strlen($apellido) > 25) {
        $error_register = 'El apellido no puede superar los 25 caracteres';
    } elseif (strlen($username) > 25) {
        $error_register = 'El nombre de usuario no puede superar los 25 caracteres';
    } elseif (strlen($email) > 50) {
        $error_register = 'El email no puede superar los 50 caracteres';
    } elseif (!validarEmail($email)) {
        $error_register = 'Email no válido';
    } elseif ($password !== $confirm_password) {
        $error_register = 'Las contraseñas no coinciden';
    } elseif (strlen($password) < 6) {
        $error_register = 'La contraseña debe tener al menos 6 caracteres';
    } elseif (strlen($password) > 255) {
        $error_register = 'La contraseña es demasiado larga';
    } elseif (!preg_match('/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/', $nombre)) {
        $error_register = 'El nombre solo puede contener letras';
    } elseif (!preg_match('/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/', $apellido)) {
        $error_register = 'El apellido solo puede contener letras';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error_register = 'El username solo puede contener letras, números y guion bajo';
    } else {
        $database = new Database();
        $conn = $database->getConnection();
        
        if ($conn) {
            $stmt = $conn->prepare("SELECT id_usuario FROM Usuario WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $error_register = 'El email ya está registrado';
            } else {
                $stmt = $conn->prepare("SELECT id_usuario FROM Usuario WHERE username = ?");
                $stmt->bind_param("s", $username);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $error_register = 'El nombre de usuario ya está en uso';
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt = $conn->prepare("INSERT INTO Usuario (nombre, apellido, username, email, contrasena) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("sssss", $nombre, $apellido, $username, $email, $hashed_password);
                    
                    if ($stmt->execute()) {
                        $success_register = '¡Registro exitoso! Ahora puedes iniciar sesión';
                        // Limpiar los campos después del registro exitoso
                        $_POST = array();
                        // Opcional: cambiar a login después de 2 segundos
                        echo "<script>setTimeout(function(){ document.getElementById('authContainer').classList.remove('right-panel-active'); }, 2000);</script>";
                    } else {
                        $error_register = 'Error al registrar el usuario';
                    }
                }
            }
            $conn->close();
        } else {
            $error_register = 'Error de conexión a la base de datos';
        }
    }
}

// Una sola imagen de fondo fija
$fondoFijo = 'assets/img/fondos/fondo.png'; // Cambia por la ruta de tu imagen preferida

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
    transition: none; /* Elimina la transición para que sea fijo */
}
</style>

<main>
    <div class="login-bg-fixed">
        <img src="<?php echo $fondoFijo; ?>" alt="Fondo fitness" id="currentBg">
    </div>

    <div class="auth-wrapper">
        <div class="auth-container" id="authContainer" <?php echo $show_register ? 'class="right-panel-active"' : ''; ?>>
            <!-- Formulario de Login -->
            <div class="form-container sign-in-container">
                <form action="" method="POST" autocomplete="off">
                    <input type="hidden" name="action" value="login">
                    <h1 class="form-title">Iniciar Sesión</h1>
                    <p class="form-subtitle">Ingresa a tu cuenta de FlowFitt</p>
                    
                    <?php if ($error_login): ?>
                    <div class="error-message"><?php echo htmlspecialchars($error_login); ?></div>
                    <?php endif; ?>
                    
                    <input type="email" name="correo" placeholder="Correo electrónico" required maxlength="50"
                        value="<?php echo isset($_POST['correo']) && $_POST['action'] === 'login' ? htmlspecialchars($_POST['correo']) : ''; ?>">
                    
                    <div class="password-field">
                        <input type="password" id="loginPassword" name="contrasena" placeholder="Contraseña" required maxlength="255">
                        <button type="button" class="toggle-password" data-target="loginPassword">
                            <i class="fa fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    
                    <div class="forgot-password-link">
                        <a href="forgot_password.php">¿Olvidaste tu contraseña?</a>
                    </div>
                    
                    <button type="submit">Ingresar</button>
                </form>
            </div>

            <!-- Formulario de Registro -->
            <div class="form-container sign-up-container">
                <form action="" method="POST" autocomplete="off">
                    <input type="hidden" name="action" value="register">
                    <p class="form-subtitle">Únete a la comunidad FlowFitt</p>
                    
                    <?php if ($error_register): ?>
                    <div class="error-message"><?php echo htmlspecialchars($error_register); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success_register): ?>
                    <div class="success-message"><?php echo htmlspecialchars($success_register); ?></div>
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <input type="text" name="nombre" placeholder="Nombre" required maxlength="25"
                            value="<?php echo isset($_POST['nombre']) && $_POST['action'] === 'register' ? htmlspecialchars($_POST['nombre']) : ''; ?>">
                        <input type="text" name="apellido" placeholder="Apellido" required maxlength="25"
                            value="<?php echo isset($_POST['apellido']) && $_POST['action'] === 'register' ? htmlspecialchars($_POST['apellido']) : ''; ?>">
                    </div>
                    
                    <input type="text" name="username" placeholder="Nombre de usuario" required maxlength="25"
                        value="<?php echo isset($_POST['username']) && $_POST['action'] === 'register' ? htmlspecialchars($_POST['username']) : ''; ?>">
                    
                    <input type="email" name="email" placeholder="Correo electrónico" required maxlength="50"
                        value="<?php echo isset($_POST['email']) && $_POST['action'] === 'register' ? htmlspecialchars($_POST['email']) : ''; ?>">
                    
                    <div class="password-field">
                        <input type="password" id="registerPassword" name="contrasena" placeholder="Contraseña (mín. 6 caracteres)" required maxlength="255">
                        <button type="button" class="toggle-password" data-target="registerPassword">
                            <i class="fa fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    
                    <div class="password-field">
                        <input type="password" id="confirmPassword" name="confirmar_contrasena" placeholder="Confirmar contraseña" required maxlength="255">
                        <button type="button" class="toggle-password" data-target="confirmPassword">
                            <i class="fa fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    
                    <button type="submit">Registrarse</button>
                </form>
            </div>

            <!-- Overlay Container -->
            <div class="overlay-container">
                <div class="overlay">
                    <div class="overlay-panel overlay-left">
                        <div class="overlay-brand">
                            <h1><span class="flow-text">FLOW</span><span class="fitt-text">FITT</span></h1>
                            <p>Tu tienda fitness</p>
                        </div>
                        <h2>¡Hola, Amigo!</h2>
                        <p>Para mantenerte conectado con nosotros, inicia sesión con tu información personal</p>
                        <button class="ghost auth-btn switch-panel" data-target="login">Iniciar Sesión</button>
                    </div>
                    <div class="overlay-panel overlay-right">
                        <div class="overlay-brand">
                            <h1><span class="flow-text">FLOW</span><span class="fitt-text">FITT</span></h1>
                            <p>Tu tienda fitness</p>
                        </div>
                        <h2>¡Bienvenido de nuevo!</h2>
                        <p>Ingresa tus datos personales y comienza tu viaje fitness con nosotros</p>
                        <button class="ghost auth-btn switch-panel" data-target="register">Registrarse</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Sistema unificado de cambio de paneles
const container = document.getElementById('authContainer');
const switchButtons = document.querySelectorAll('.switch-panel');

switchButtons.forEach(button => {
    button.addEventListener('click', (e) => {
        e.preventDefault();
        const target = button.getAttribute('data-target');
        
        if (target === 'register') {
            container.classList.add('right-panel-active');
        } else {
            container.classList.remove('right-panel-active');
        }
    });
});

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