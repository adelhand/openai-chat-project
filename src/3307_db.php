<?php
require_once __DIR__ . '/env.php';

// charge le .env une seule fois
static $envLoaded = false;
if (!$envLoaded) {
    loadEnv(__DIR__ . '/../.env');
    $envLoaded = true;
}

function env(string $key, ?string $default = null): ?string
{
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;

    $host = env('DB_HOST');
    $name = env('DB_NAME');
    $user = env('DB_USER');
    $pass = env('DB_PASS');
    /*$port = $_ENV['DB_PORT'] ?? '3307'; A modifier avec $port = $_ENV['DB_PORT'] ?? '330'
    Et ajouter DB_PORT=3307  Dans .env
    */
    $port = $_ENV['DB_PORT'] ?? '3307';




    if (!$host || !$name || !$user) {
        throw new RuntimeException("Variables DB manquantes dans .env");
    }

    //$dsn = "mysql:host=$host;port=3307;dbname=$name;charset=utf8mb4";
    $dsn = "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    return $pdo;
}
