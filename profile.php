<?php
require_once 'conexion.php';
require_once 'auth.php';

// Obtener datos del usuario
$user_data = null;
$error_message = '';
$success_message = '';

if (isset($_SESSION['user_id'])) {
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        $stmt = $conn->prepare("SELECT id_usuario, nombre, apellido, email, username, fecha_creacion, ultimo_login FROM usuario WHERE id_usuario = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user_data = $result->fetch_assoc();
        }
        
        $stmt->close();
        $conn->close();
    }
}

if (!$user_data) {
    header("Location: login.php");
    exit;
}

require_once 'header.php';
?>


<main>
    <div class="profile-container">
        <div class="profile-header">
            <h1>Mi Perfil</h1>
            <p>Gestiona tu información personal y configuración de cuenta</p>
        </div>

        <div class="profile-content">
            <!-- Sidebar -->
            <div class="profile-sidebar">
                <div class="profile-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="profile-name">
                    <h2><?php echo htmlspecialchars($user_data['nombre'] . ' ' . $user_data['apellido']); ?></h2>
                    <p><?php echo htmlspecialchars($user_data['email']); ?></p>
                </div>
                <div class="profile-stats">
                    <div class="stat-item">
                        <span>Miembro desde</span>
                        <strong><?php echo date('d/m/Y', strtotime($user_data['fecha_creacion'] ?? 'now')); ?></strong>
                    </div>
                    <div class="stat-item">
                        <span>Último acceso</span>
                        <strong><?php echo $user_data['ultimo_login'] ? date('d/m/Y', strtotime($user_data['ultimo_login'])) : 'N/A'; ?></strong>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="profile-main">
                <div class="profile-tabs">
                    <button class="tab-button active" onclick="switchTab('personal')">
                        <i class="fas fa-user"></i> Información Personal
                    </button>
                    <button class="tab-button" onclick="switchTab('security')">
                        <i class="fas fa-lock"></i> Seguridad
                    </button>
                </div>

                <!-- Tab: Información Personal -->
                <div id="tab-personal" class="tab-content active">
                    <div id="messages-container"></div>
                    
                    <form id="form-personal-info" onsubmit="return actualizarPerfil(event)">
                        <div class="form-section">
                            <h3>Datos Personales</h3>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="nombre">Nombre *</label>
                                    <input type="text" id="nombre" name="nombre" 
                                           value="<?php echo htmlspecialchars($user_data['nombre']); ?>" 
                                           required>
                                </div>
                                <div class="form-group">
                                    <label for="apellido">Apellido *</label>
                                    <input type="text" id="apellido" name="apellido" 
                                           value="<?php echo htmlspecialchars($user_data['apellido']); ?>" 
                                           required>
                                </div>
                                <div class="form-group">
                                    <label for="username">Nombre de usuario</label>
                                    <input type="text" id="username" name="username" 
                                           value="<?php echo htmlspecialchars($user_data['username'] ?? ''); ?>" 
                                           placeholder="Opcional">
                                    <span class="info-text">Tu nombre de usuario es opcional</span>
                                </div>
                                <div class="form-group">
                                    <label for="email">Email *</label>
                                    <input type="email" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($user_data['email']); ?>" 
                                           disabled>
                                    <span class="info-text">Contacta soporte para cambiar tu email</span>
                                </div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn-save">
                                <i class="fas fa-save"></i> Guardar Cambios
                            </button>
                            <button type="button" class="btn-cancel" onclick="resetForm()">
                                <i class="fas fa-times"></i> Cancelar
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Tab: Seguridad -->
                <div id="tab-security" class="tab-content">
                    <div id="password-messages-container"></div>
                    
                    <form id="form-change-password" onsubmit="return cambiarContrasena(event)">
                        <div class="form-section">
                            <h3>Cambiar Contraseña</h3>
                            <div class="form-grid">
                                <div class="form-group full-width">
                                    <label for="password_actual">Contraseña Actual *</label>
                                    <input type="password" id="password_actual" name="password_actual" 
                                           required placeholder="Ingresa tu contraseña actual">
                                </div>
                                <div class="form-group">
                                    <label for="password_nueva">Nueva Contraseña *</label>
                                    <input type="password" id="password_nueva" name="password_nueva" 
                                           required placeholder="Mínimo 6 caracteres">
                                </div>
                                <div class="form-group">
                                    <label for="password_confirmar">Confirmar Contraseña *</label>
                                    <input type="password" id="password_confirmar" name="password_confirmar" 
                                           required placeholder="Repite la nueva contraseña">
                                </div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn-save">
                                <i class="fas fa-lock"></i> Cambiar Contraseña
                            </button>
                            <button type="button" class="btn-cancel" onclick="resetPasswordForm()">
                                <i class="fas fa-times"></i> Cancelar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Cambiar entre tabs
function switchTab(tabName) {
    // Ocultar todos los tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Desactivar todos los botones
    document.querySelectorAll('.tab-button').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Activar tab seleccionado
    document.getElementById('tab-' + tabName).classList.add('active');
    event.target.classList.add('active');
}

// Actualizar perfil
async function actualizarPerfil(event) {
    event.preventDefault();
    
    const formData = new FormData(event.target);
    const data = Object.fromEntries(formData);
    
    try {
        const response = await fetch('api/update_profile.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            mostrarMensaje('messages-container', result.message, 'success');
            
            // Actualizar nombre en el header si cambió
            if (result.nombre_actualizado) {
                const userNameDisplay = document.querySelector('.user-name-display');
                const dropdownName = document.querySelector('.dropdown-header .user-name');
                if (userNameDisplay) userNameDisplay.textContent = data.nombre + ' ' + data.apellido;
                if (dropdownName) dropdownName.textContent = data.nombre + ' ' + data.apellido;
            }
        } else {
            mostrarMensaje('messages-container', result.error, 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarMensaje('messages-container', 'Error de conexión al servidor', 'error');
    }
}

// Cambiar contraseña
async function cambiarContrasena(event) {
    event.preventDefault();
    
    const formData = new FormData(event.target);
    const data = Object.fromEntries(formData);
    
    // Validar que las contraseñas coincidan
    if (data.password_nueva !== data.password_confirmar) {
        mostrarMensaje('password-messages-container', 'Las contraseñas no coinciden', 'error');
        return false;
    }
    
    // Validar longitud
    if (data.password_nueva.length < 6) {
        mostrarMensaje('password-messages-container', 'La contraseña debe tener al menos 6 caracteres', 'error');
        return false;
    }
    
    try {
        const response = await fetch('api/change_password.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            mostrarMensaje('password-messages-container', result.message, 'success');
            resetPasswordForm();
        } else {
            mostrarMensaje('password-messages-container', result.error, 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarMensaje('password-messages-container', 'Error de conexión al servidor', 'error');
    }
}

function mostrarMensaje(containerId, mensaje, tipo) {
    const container = document.getElementById(containerId);
    container.innerHTML = `
        <div class="alert alert-${tipo}">
            <i class="fas fa-${tipo === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
            ${mensaje}
        </div>
    `;
    
    // Auto-ocultar después de 5 segundos
    setTimeout(() => {
        container.innerHTML = '';
    }, 5000);
}

function resetForm() {
    location.reload();
}

function resetPasswordForm() {
    document.getElementById('form-change-password').reset();
}
</script>

<?php require_once 'footer.php'; ?>