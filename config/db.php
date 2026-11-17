<?php
// Database connection (PDO). XAMPP defaults: user root, empty password.
// Returns the same connection every time it is called.
function db()
{
    static $pdo = null;

    if ($pdo === null) {
        $host = 'localhost';
        $name = 'halukay';
        $user = 'root';
        $pass = '';

        $dsn = "mysql:host=$host;dbname=$name;charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // errors throw exceptions
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // rows come back as arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements
        ];

        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $ex) {
            // Do not show connection details to visitors.
            error_log('DB connection failed: ' . $ex->getMessage());
            http_response_code(500);
            exit('Sorry, the site is having database trouble. Please try again later.');
        }
    }

    return $pdo;
}
