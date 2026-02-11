<?php
// includes/database.php

class Database {
    private $host = "localhost";
    private $username = "root";
    private $password = "";
    private $database = "ecommerce_smartphone";
    private $connection;
    
    // UBAH INI: Ganti private menjadi public
    public function __construct() {  // <-- UBAH 'private' MENJADI 'public'
        $this->connection = new mysqli(
            $this->host, 
            $this->username, 
            $this->password, 
            $this->database
        );
        
        if ($this->connection->connect_error) {
            die("Connection failed: " . $this->connection->connect_error);
        }
        
        $this->connection->set_charset("utf8mb4");
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function escape($string) {
        return $this->connection->real_escape_string($string);
    }
    
    public function query($sql) {
        return $this->connection->query($sql);
    }
    
    public function __destruct() {
        if ($this->connection) {
            $this->connection->close();
        }
    }
}
?>