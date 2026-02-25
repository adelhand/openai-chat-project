<?php
declare(strict_types=1);

#require_once __DIR__ . '/.../db.php';
#require_once __DIR__ . '/src/db.php';
#require_once __DIR__ . '/../auth/auth.php';
#include $_SERVER['DOCUMENT_ROOT'].'/OPENAI_2026/chat_V22_je19-02-15h/src/db.php';
#include $_SERVER['DOCUMENT_ROOT'].'/OPENAI_2026/chat_V22_je19-02-15h/api/auth/auth.php';

require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../auth/auth.php';

require_admin();

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

$name  = trim((string)($data['name'] ?? ''));
$email = trim((string)($data['email'] ?? ''));
$role  = (string)($data['role'] ?? 'tester');
$pass  = (string)($data['password'] ?? '');

if ($name === '' || $email === '' || $pass === '') {
  json_out(['ok'=>false,'error'=>'name, email, password requis'], 400);
}
if (!in_array($role, ['admin','tester'], true)) {
  json_out(['ok'=>false,'error'=>'role invalide'], 400);
}

$hash = password_hash($pass, PASSWORD_DEFAULT);

$pdo = db();
try {
  $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, is_active, created_at, updated_at)
                         VALUES (?, ?, ?, ?, 1, NOW(), NOW())");
  $stmt->execute([$name, $email, $hash, $role]);
  json_out(['ok'=>true,'user_id'=>(int)$pdo->lastInsertId()]);
} catch (PDOException $e) {
  // si email unique
  json_out(['ok'=>false,'error'=>'Impossible de créer ce compte (email déjà utilisé ?)'], 400);
}