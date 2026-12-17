<?php
// config/db.php — Conexión única a la base de datos con PDO.
// NO se sube a GitHub (está en .gitignore). En local copia este archivo como db.php.
// En Docker/Render el Dockerfile lo copia solo y los datos llegan por variables de entorno:
//   DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS y DB_SSL=1 si el proveedor exige SSL.
// Sin variables usa los valores de XAMPP (root sin contraseña).

$env = static fn(string $k, string $def): string => ($v = getenv($k)) !== false && $v !== '' ? $v : $def;

$host    = $env('DB_HOST', 'localhost');
$port    = $env('DB_PORT', '3306');
$db      = $env('DB_NAME', 'sistema_gestion');
$user    = $env('DB_USER', 'root');
$pass    = getenv('DB_PASS') !== false ? getenv('DB_PASS') : ''; // En XAMPP la contraseña de root viene vacía
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errores como excepciones
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // filas como arreglos asociativos
    PDO::ATTR_EMULATE_PREPARES   => false,                  // consultas preparadas reales
];
if ($env('DB_SSL', '0') === '1') {
    // Bases en la nube (Aiven, TiDB, Railway…): conexión cifrada con los certificados del sistema
    $options[PDO::MYSQL_ATTR_SSL_CA] = $env('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt');
}

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudo conectar a la base de datos. Revisa que MySQL esté encendido (o las variables DB_* en el servidor).');
}
