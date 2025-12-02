<?php
class Database {
    private $host = "localhost";
    private $db_name = "flowfitt";
    private $username = "root"; // Usuario por defecto XAMPP
    private $password = ""; // Password por defecto XAMPP (vacío)
    public $conn;
    public $error;

    // Conexión MySQLi
    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new mysqli($this->host, $this->username, $this->password, $this->db_name);
            
            if ($this->conn->connect_error) {
                throw new Exception("Error de conexión MySQL: " . $this->conn->connect_error);
            }
            
            $this->conn->set_charset("utf8mb4");
            
        } catch (Exception $e) {
            $this->error = $e->getMessage();
            error_log("Error DB: " . $this->error);
        }
        return $this->conn;
    }

    // Conexión PDO (recomendado para seguridad)
    public function getPDOConnection() {
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            $pdo = new PDO($dsn, $this->username, $this->password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            return $pdo;
        } catch (PDOException $e) {
            error_log("Error PDO: " . $e->getMessage());
            die("Error de conexión a la base de datos. Por favor, intenta más tarde.");
        }
    }
}

// Función para probar la conexión y ver tablas
function testDatabaseConnection() {
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        echo "<div style='background: #d4edda; color: #155724; padding: 15px; margin: 10px; border-radius: 5px;'>
                <strong>✅ Conexión exitosa a MySQL</strong><br>
                Base de datos: tienda_ropa<br>
                Servidor: localhost
              </div>";
        
        // Verificar tablas
        $result = $conn->query("SHOW TABLES");
        if ($result->num_rows > 0) {
            echo "<div style='background: #fff3cd; color: #856404; padding: 15px; margin: 10px; border-radius: 5px;'>
                    <strong>📊 Tablas en tu base de datos:</strong><br>";
            while ($row = $result->fetch_array()) {
                echo "• " . $row[0] . "<br>";
            }
            echo "</div>";
        } else {
            echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; margin: 10px; border-radius: 5px;'>
                    <strong>⚠️ No hay tablas.</strong> Ejecuta el SQL de creación primero.
                  </div>";
        }
        
        $conn->close();
    } else {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; margin: 10px; border-radius: 5px;'>
                <strong>❌ Error de conexión:</strong><br>" . $database->error . "
              </div>";
    }
}

// Solo ejecutar test si se accede directamente
if (basename(__FILE__) == basename($_SERVER['SCRIPT_FILENAME'])) {
    testDatabaseConnection();
}
?>