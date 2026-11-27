
<?php

class Database
{
    private string $host;
    private string $database;
    private string $username;
    private string $password;
    private string $port;

    public function __construct()
    {
        $this->host = getenv("DB_HOST")
            ?: getenv("MYSQLHOST")
            ?: "mysql";

        $this->database = getenv("DB_NAME")
            ?: getenv("MYSQLDATABASE")
            ?: "open_day_valle_grande";

        $this->username = getenv("DB_USER")
            ?: getenv("MYSQLUSER")
            ?: "root";

        $this->password = getenv("DB_PASSWORD")
            ?: getenv("MYSQLPASSWORD")
            ?: "";

        $this->port = getenv("DB_PORT")
            ?: getenv("MYSQLPORT")
            ?: "3306";
    }

    public function connect(): PDO
    {
        try {
            $dsn = "mysql:host={$this->host};"
                . "port={$this->port};"
                . "dbname={$this->database};"
                . "charset=utf8mb4";

            $conexion = new PDO(
                $dsn,
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
<<<<<<< HEAD
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => 10
                ]
            );

            return $conexion;

        } catch (PDOException $e) {

            error_log(
                "Error de conexión MySQL: " . $e->getMessage()
            );

            throw new RuntimeException(
                "No se pudo conectar con la base de datos.",
                0,
                $e
=======
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );

            return $connection;

        } catch (PDOException $e) {
            error_log("Error de conexión MySQL: " . $e->getMessage());

            throw new Exception(
                "No se pudo conectar con la base de datos."
>>>>>>> 97bdd79a15d9856408608ac2501d87467be32ca4
            );
        }
    }
}
