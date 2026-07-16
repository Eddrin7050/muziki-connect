<?php
/**
 * Database.php
 * Singleton PDO connection wrapper.
 * Demonstrates: Encapsulation, Singleton design pattern
 */

class Database
{
    private static ?Database $instance = null;
    private PDO $connection;

    // Private constructor prevents direct instantiation (Singleton)
    private function __construct()
    {
        $host = 'localhost';
        $dbname = 'muziki_connect';
        $username = 'root';
        $password = '';

        try {
            $this->connection = new PDO(
                "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }

    // Prevent cloning of the singleton instance
    private function __clone() {}
}
