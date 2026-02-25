<?php
declare(strict_types=1);

#require_once __DIR__ . '/../db.php';
#require_once __DIR__ . '/auth.php';

require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/auth.php';

#include $_SERVER['DOCUMENT_ROOT'].'/OPENAI_2026/chat_V22_je19-02-15h/src/db.php';
#include $_SERVER['DOCUMENT_ROOT'].'/OPENAI_2026/chat_V2_loginCount/api/auth/auth.php';


start_session_once();

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

$email = trim((string)($data['email'] ?? ''));
$pass  = (string)($data['password'] ?? '');

if ($email === '' || $pass === '') {
  json_out(['ok'=>false,'error'=>'Email et mot de passe requis'], 400);
}

$pdo = db();
$stmt = $pdo->prepare("SELECT id, name, email, password_hash, role, is_active FROM users WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
$u = $stmt->fetch();

if (!$u || !(int)$u['is_active']) {
  json_out(['ok'=>false,'error'=>'Identifiants invalides'], 401);
}
if (!password_verify($pass, $u['password_hash'])) {
  json_out(['ok'=>false,'error'=>'Identifiants invalides'], 401);
}

// OK
$_SESSION['user'] = [
  'id'    => (int)$u['id'],
  'name'  => (string)$u['name'],
  'email' => (string)$u['email'],
  'role'  => (string)$u['role'],
];

// optionnel
$pdo->prepare("UPDATE users SET last_login_at = NOW(), updated_at = NOW() WHERE id = ?")->execute([(int)$u['id']]);

json_out(['ok'=>true,'user'=>$_SESSION['user']]);