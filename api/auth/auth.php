<?php
// api/auth/auth.php
declare(strict_types=1);

function start_session_once(): void {
  if (session_status() === PHP_SESSION_NONE) {
    // local dev: cookie secure = false
    session_set_cookie_params([
      'httponly' => true,
      'samesite' => 'Lax',
      'secure'   => false,
    ]);
    session_start();
  }
}

function json_out(array $data, int $code = 200): void {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit;
}

function current_user(): ?array {
  start_session_once();
  return $_SESSION['user'] ?? null; // ['id'=>..,'role'=>..,'email'=>..,'name'=>..]
}

function require_login(): array {
  $u = current_user();
  if (!$u) json_out(['ok'=>false,'error'=>'Non authentifié'], 401);
  return $u;
}

function require_admin(): array {
  $u = require_login();
  if (($u['role'] ?? '') !== 'admin') {
    json_out(['ok'=>false,'error'=>'Accès refusé'], 403);
  }
  return $u;
}