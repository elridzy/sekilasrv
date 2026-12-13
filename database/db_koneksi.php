<?php

// Ambil kredensial dari Environment Variables (EthioDeploy), fallback ke Laragon lokal
$host     = getenv('DB_HOST') ?: 'localhost';
$port     = getenv('DB_PORT') ?: '5432';
$dbname   = getenv('DB_NAME') ?: 'db_sekilasrv';
$user     = getenv('DB_USER') ?: 'postgres';
$password = getenv('DB_PASS') ?: '080421';

// Tambahkan sslmode=require jika terhubung ke server remote (bukan localhost)
$ssl = ($host !== 'localhost' && $host !== '127.0.0.1') ? ';sslmode=require' : '';

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname$ssl";
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}