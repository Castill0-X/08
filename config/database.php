<?php

$host = '127.0.0.1';
$dbname = 'ti3062-08';
$username = 'root';
$password = '';

try {
    $conexion = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {
    error_log('Error de conexión a la base de datos: ' . $e->getMessage());

    die('No fue posible conectar con la base de datos.');
}
