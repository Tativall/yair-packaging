<?php
function getPgConnection() {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dbUrl = getenv('DATABASE_URL') ?: getenv('INTERNAL_DATABASE_URL');
    if (!$dbUrl) return null;

    $parts = parse_url($dbUrl);
    if (!$parts || empty($parts['host'])) return null;

    $host = $parts['host'];
    $port = $parts['port'] ?? 5432;
    $db   = ltrim($parts['path'] ?? '', '/');
    $user = $parts['user'] ?? '';
    $pass = $parts['pass'] ?? '';

    $dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=require";
    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $pdo;
    } catch (Throwable $e) {
        return null;
    }
}
