<?php

// Sesión específica para admin
session_name('admin_session');
session_start();

if (isset($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit;
}


$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'conexion.php';
    
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = 'Todos los campos son obligatorios';
    } else {
        $database = new Database();
        $conn = $database->getConnection();
        
        if ($conn) {
            $stmt = $conn->prepare("SELECT id_admin, username, password, nombre, email FROM administradores WHERE username = ? AND activo = 1");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $admin = $result->fetch_assoc();
                
                if (password_verify($password, $admin['password'])) {
                    session_regenerate_id(true);
                    
                    $_SESSION['admin_id'] = $admin['id_admin'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_nombre'] = $admin['nombre'];
                    $_SESSION['admin_email'] = $admin['email'];
                    $_SESSION['admin_login_time'] = time();
                    
                    $updateStmt = $conn->prepare("UPDATE administradores SET ultimo_acceso = NOW() WHERE id_admin = ?");
                    $updateStmt->bind_param("i", $admin['id_admin']);
                    $updateStmt->execute();
                    
                    header("Location: admin_dashboard.php");
                    exit;
                } else {
                    $error = 'Contraseña incorrecta';
                }
            } else {
                $error = 'Usuario no encontrado';
            }
            $conn->close();
        } else {
            $error = 'Error de conexión a la base de datos';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - FlowFitt</title>
    <link rel="icon" type="image/x-icon" href="assets/img/logo_admin.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @font-face {
            font-family: 'ThickerInline';
            src: url('fonts/thicker-inline-italic.otf') format('opentype');
            font-weight: 400;
            font-style: italic;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #520e0e 0%, #ff0000 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow: hidden;
        }

        /* Efecto de partículas de fondo */
        body::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.05) 0%, transparent 50%),
                        radial-gradient(circle at 80% 80%, rgba(255, 255, 255, 0.05) 0%, transparent 50%);
            animation: pulse 4s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 0.5; }
            50% { opacity: 1; }
        }

        h1 {
            position: absolute;
            top: 30px;
            color: #fff;
            font-size: 3rem;
            font-weight: 900;
            text-shadow: 2px 4px 8px rgba(0, 0, 0, 0.3);
            letter-spacing: 8px;
            opacity: 0;
            animation: appear 0.8s forwards;
            z-index: 10;
        }

        .card {
            position: relative;
            background: #fff;
            width: 100%;
            max-width: 900px;
            min-height: 450px;
            display: flex;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
            overflow: hidden;
            animation: appear 1s forwards;
            z-index: 5;
        }

        /* Sección de login */
        .signn {
            flex: 1;
            padding: 50px 40px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #fff;
        }

        .adminprof {
            margin-bottom: 30px;
        }

        .fa-user-secret {
            font-size: 80px;
            color: #520e0e;
            text-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            border: 4px solid #520e0e;
            border-radius: 50%;
            padding: 30px;
            background: linear-gradient(135deg, #ffebeb 0%, #ffe0e0 100%);
            opacity: 0;
            animation: appear 0.5s forwards 0.8s;
        }

        form {
            width: 100%;
            max-width: 400px;
        }

        .username, .pass {
            position: relative;
            margin-bottom: 25px;
            opacity: 0;
            animation: appear 0.8s forwards 1s;
        }

        .username span, .pass span {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            z-index: 2;
        }

        .form-control {
            width: 100%;
            padding: 15px 15px 15px 45px;
            border: none;
            border-bottom: 2px solid #ddd;
            background: transparent;
            font-size: 1rem;
            color: #333;
            transition: all 0.4s ease;
            outline: none;
        }

        .form-control:focus {
            border-bottom-color: #520e0e;
        }

        .form-control:focus + span {
            color: #520e0e;
        }

        .form-control::placeholder {
            color: #999;
        }

        .view {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #666;
            font-size: 1.1rem;
            opacity: 0.5;
            transition: all 0.3s ease;
            z-index: 2;
        }

        .view:hover {
            opacity: 1;
            color: #520e0e;
        }

        .view.active {
            opacity: 1;
            color: #520e0e;
        }

        .btn-primary {
            width: 100%;
            padding: 15px;
            margin-top: 20px;
            background: linear-gradient(135deg, #520e0e 0%, #ff0000 100%);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 2px;
            box-shadow: 0 6px 20px rgba(82, 14, 14, 0.4);
            transition: all 0.3s ease;
            opacity: 0;
            animation: appear 0.8s forwards 1.2s;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(82, 14, 14, 0.6);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        /* Sección de fecha y hora */
        .date {
            flex: 0 0 350px;
            background: linear-gradient(135deg, #2c0808 0%, #520e0e 100%);
            color: #fff;
            padding: 50px 30px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .date::before {
            content: '';
            position: absolute;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .date * {
            position: relative;
            z-index: 1;
        }

        .date .fa-calendar {
            font-size: 70px;
            text-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
            margin-bottom: 40px;
            opacity: 0;
            animation: appear 0.5s forwards 0.8s;
        }

        #mon {
            font-size: 32px;
            font-weight: 900;
            margin-bottom: 15px;
            opacity: 0;
            animation: appear 0.8s forwards 1s;
        }

        #weekday {
            font-size: 26px;
            font-weight: 300;
            font-style: italic;
            margin-bottom: 15px;
            opacity: 0;
            animation: appear 0.8s forwards 1s;
        }

        #time {
            font-size: 36px;
            font-weight: 700;
            letter-spacing: 2px;
            margin-top: 20px;
            font-family: 'Courier New', monospace;
            opacity: 0;
            animation: appear 0.8s forwards 1.2s;
        }

        .back-link {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            text-align: center;
        }

        .back-link a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-link a:hover {
            color: #fff;
            transform: translateY(-2px);
        }

        /* Mensaje de error */
        .error {
            background: rgba(231, 76, 60, 0.1);
            color: #c0392b;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid #e74c3c;
            font-size: 0.95rem;
            text-align: center;
            animation: shake 0.5s;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }

        @keyframes appear {
            0% {
                opacity: 0;
                transform: scale(0.8) translateY(20px);
            }
            100% {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            h1 {
                font-size: 2rem;
                top: 15px;
                letter-spacing: 4px;
            }

            .card {
                flex-direction: column;
                max-width: 500px;
            }

            .date {
                flex: 0 0 auto;
                padding: 30px 20px;
            }

            .signn {
                padding: 40px 30px;
            }

            .fa-user-secret {
                font-size: 60px;
                padding: 20px;
            }

            #time {
                font-size: 28px;
            }

            #mon {
                font-size: 24px;
            }
        }

        @media (max-width: 480px) {
            .card {
                margin-top: 80px;
            }

            .signn {
                padding: 30px 20px;
            }

            .btn-primary {
                padding: 12px;
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <h1 class="text-center">PANEL DE ADMINISTRACIÓN</h1>
    
    <div class="card">
        <div class="signn">
            <div class="text-center adminprof">
                <i class="fa fa-user-secret"></i>
            </div>
            
            <?php if (isset($error) && $error): ?>
            <div class="error">⚠️ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="username">
                    <input class="form-control" type="text" name="username" id="username" placeholder="Usuario" required autocomplete="off" />
                    <span class="fa fa-user"></span>
                </div>
                
                <div class="pass">
                    <input class="form-control" id="seecret" type="password" name="password" placeholder="Contraseña" required />
                    <span class="fa fa-unlock-alt"></span>
                    <i class="fa-solid fa-eye view"></i>
                </div>
                
                <button type="submit" class="btn btn-primary">Ingresar</button>
            </form>
        </div>
        
        <div class="date">
            <i class="fa fa-calendar"></i>
            <div id="mon"></div>
            <div id="weekday"></div>
            <div id="time"></div>
        </div>
    </div>

    <div class="back-link">
        <a href="index.php">
            <i class="fa fa-arrow-left"></i>
            Volver a la tienda
        </a>
    </div>

    <script>
        // Mostrar/ocultar contraseña
        const viewIcon = document.querySelector('.view');
        
        viewIcon.addEventListener('click', function() {
            const passwordInput = document.getElementById('seecret');
            passwordInput.type = passwordInput.type === 'password' ? 'text' : 'password';
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                this.classList.remove('fa-eye');
                this.classList.add('fa-eye-slash');
                this.classList.add('active');
            } else {
                passwordInput.type = 'password';
                this.classList.remove('fa-eye-slash');
                this.classList.add('fa-eye');
                this.classList.remove('active');
            }
        });

        // Mostrar fecha y hora
        const days = ["Domingo", "Lunes", "Martes", "Miércoles", "Jueves", "Viernes", "Sábado"];
        const months = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];
        
        const today = new Date();
        document.getElementById("mon").innerHTML = months[today.getMonth()] + " " + today.getDate();
        document.getElementById("weekday").innerHTML = days[today.getDay()];

        // Mostrar hora actualizada cada segundo
        function updateTime() {
            const now = new Date();
            let hours = now.getHours();
            let minutes = now.getMinutes();
            let seconds = now.getSeconds();
            let part = hours >= 12 ? " PM" : " AM";
            
            // Convertir a formato 12 horas
            hours = hours % 12;
            hours = hours ? hours : 12; // de 0 a 12
            
            // Add leading zeros
            hours = hours < 10 ? "0" + hours : hours;
            minutes = minutes < 10 ? "0" + minutes : minutes;
            seconds = seconds < 10 ? "0" + seconds : seconds;
            
            const time = hours + ":" + minutes + ":" + seconds + part;
            document.getElementById("time").innerHTML = time;
        }

        // Llamada inicial y establecer intervalo
        updateTime();
        setInterval(updateTime, 1000);
    </script>
</body>
</html>