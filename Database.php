
<?php

class Database {

    private static $instance = null;

    private $conn;

    // Private constructor
    private function __construct() {

        $host = "localhost";
        $dbname = "noq_db";
        $username = "root";
        $password = "";

        try {

            $this->conn = new PDO(
                "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                $username,
                $password
            );

            $this->conn->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

        } catch (PDOException $e) {

            die("Database connection failed!");

        }
    }

    // Return the same database object
    public static function getInstance() {

        if (self::$instance === null) {

            self::$instance = new Database();

        }

        return self::$instance;
    }

    // Get database connection
    public function getConnection() {

        return $this->conn;

    }

}

?>
