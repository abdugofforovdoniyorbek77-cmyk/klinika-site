<?php

$localConfigPath = __DIR__ . DIRECTORY_SEPARATOR . "config.local.php";

if (!is_file($localConfigPath)) {
    error_log("Database configuration is missing. Copy config.example.php to config.local.php.");
    http_response_code(500);
    exit("Bazaga ulanish sozlamalari topilmadi.");
}

$dbConfig = require $localConfigPath;

try {
    $conn = new PDO(
        "mysql:host={$dbConfig['host']};port={$dbConfig['port']};dbname={$dbConfig['database']};charset=utf8mb4",
        $dbConfig['username'],
        $dbConfig['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("MySQL bazasiga ulanishda xatolik yuz berdi.");
}
