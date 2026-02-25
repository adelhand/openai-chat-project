<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../src/db.php';

try {
  if (session_status() === PHP_SESSION_NONE) session_start();
  $user = $_SESSION['user'] ?? null;
  $userId = $user ? (int)($user['id'] ?? 0) : 0;

  $domaineId = (int)($_GET['domaine_id'] ?? 0);
  $visitorId = trim((string)($_GET['visitor_id'] ?? ''));

  if ($domaineId <= 0) throw new RuntimeException("domaine_id requis");

  $pdo = db();

  if ($userId > 0) {
    // tester/admin : liste de ses conversations
    $stmt = $pdo->prepare("
      SELECT id, title, session_id, last_seen_at, created_at
      FROM conversations
      WHERE domaine_id = ? AND user_id = ?
      ORDER BY COALESCE(last_seen_at, created_at) DESC, id DESC
      LIMIT 50
    ");
    $stmt->execute([$domaineId, $userId]);
  } else {
    // visitor : liste par visitor_id
    if ($visitorId === '') throw new RuntimeException("visitor_id requis");
    $stmt = $pdo->prepare("
      SELECT id, title, session_id, last_seen_at, created_at
      FROM conversations
      WHERE domaine_id = ? AND visitor_id = ? AND user_id IS NULL
      ORDER BY COALESCE(last_seen_at, created_at) DESC, id DESC
      LIMIT 50
    ");
    $stmt->execute([$domaineId, $visitorId]);
  }

  $rows = $stmt->fetchAll();
  echo json_encode(["ok" => true, "conversations" => $rows], JSON_UNESCAPED_UNICODE);
  exit;

} catch (Throwable $e) {
  http_response_code(400);
  echo json_encode(["ok" => false, "error" => $e->getMessage()], JSON_UNESCAPED_UNICODE);
  exit;
}