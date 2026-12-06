<?php
// config/db.php — Conexión única a la base de datos con PDO.
// NO se sube a GitHub (está en .gitignore). Cada quien copia db.example.php.

$host = 'localhost';
$db = 'sistema_gestion';
$user = 'root';
$pass = ''; // En XAMPP la contraseña de root viene vacía
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errores como excepciones
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // filas como arreglos asociativos
    PDO::ATTR_EMULATE_PREPARES   => false,                // consultas preparadas reales
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudo conectar a la base de datos. Revisa que MySQL esté encendido en XAMPP.');
}