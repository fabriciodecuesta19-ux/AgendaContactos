
<?php

class Database
{
    private $conn;

    public function conectar()
    {
        $envPath = __DIR__ . '/.env';

        if (!file_exists($envPath)) {
            error_log("No se encontró el archivo de configuración .env");
            return null;
        }

        $config = parse_ini_file($envPath);

        if ($config === false) {
            error_log("No se pudo leer el archivo .env");
            return null;
        }

        $host = $config['DB_HOST'];
        $db_name = $config['DB_NAME'];
        $username = $config['DB_USER'];
        $password = $config['DB_PASSWORD'];

        try {
            $this->conn = new PDO(
                "mysql:host=$host;dbname=$db_name;charset=utf8mb4",
                $username,
                $password
            );

            $this->conn->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $this->conn->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

        } catch (PDOException $e) {
            error_log("Error de conexión a la base de datos: " . $e->getMessage());
            return null;
        }

        return $this->conn;
    }
}
