<?php
// src/env.php

function loadEnv(string $path): void
{
    if (!file_exists($path)) {
        throw new RuntimeException(".env introuvable : $path");
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);

        // Ignore commentaires
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        // KEY=VALUE
        if (!str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        // Ne pas écraser une variable déjà définie
        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}
