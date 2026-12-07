<?php

if (!function_exists('db')) {
    function db(): PDO
    {
        static $pdo = null;
        if ($pdo === null) {
            try {
                $pdo = new PDO('mysql:host=localhost;dbname=rekap_nilai;charset=utf8mb4', 'root', '', [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
            } catch (PDOException $e) {
                die('Database tidak terhubung. Pastikan MySQL berjalan dan database.sql sudah diimpor.');
            }
        }
        return $pdo;
    }
}
