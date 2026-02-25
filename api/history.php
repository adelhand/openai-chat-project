<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../src/db.php';

try {
  if (session_status() === PHP_SESSION_NONE) session_start();
  $user = $_SESSION['user'] ?? null;
  $userId = $user ? (int)($user['id'] ?? 0) : 0;

  $pdo = db();

  $limit = (int)($_GET['limit'] ?? 30);
  if ($limit < 1 || $limit > 200) $limit = 30;

  // MODE B : clic sur une conversation (par ID)
  $conversationId = (int)($_GET['conversation_id'] ?? 0);
  $visitorId = trim((string)($_GET['visitor_id'] ?? ''));

  if ($conversationId > 0) {
    if ($userId > 0) {
      $stmt = $pdo->prepare("SELECT id, domaine_id, session_id, title FROM conversations WHERE id=? AND user_id=? LIMIT 1");
      $stmt->execute([$conversationId, $userId]);
    } else {
      if ($visitorId === '') throw new RuntimeException("visitor_id requis");
      $stmt = $pdo->prepare("SELECT id, domaine_id, session_id, title FROM conversations WHERE id=? AND visitor_id=? AND user_id IS NULL LIMIT 1");
      $stmt->execute([$conversationId, $visitorId]);
    }

    $conv = $stmt->fetch();
    if (!$conv) throw new RuntimeException("Conversation introuvable ou accès refusé");

    $stmt = $pdo->prepare("
      SELECT role, content, created_at
      FROM messages
      WHERE conversation_id = ?
      ORDER BY created_at ASC, id ASC
      LIMIT ?
    ");
    $stmt->bindValue(1, (int)$conversationId, PDO::PARAM_INT);
    $stmt->bindValue(2, (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    $msgs = $stmt->fetchAll();

    echo json_encode([
      "ok" => true,
      "conversation" => [
        "id" => (int)$conv["id"],
        "domaine_id" => (int)$conv["domaine_id"],
        "session_id" => $conv["session_id"],
        "title" => $conv["title"]
      ],
      "conversation_id" => (int)$conv["id"],
      "title" => $conv["title"],
      "messages" => $msgs
    ], JSON_UNESCAPED_UNICODE);
    exit;
  }

  // MODE A : refresh par domaine + session_id (compat V1)
  $domaineId = (int)($_GET['domaine_id'] ?? 0);
  $sessionId = trim((string)($_GET['session_id'] ?? ''));

  if ($domaineId <= 0) throw new RuntimeException("domaine_id requis");
  if ($sessionId === '') throw new RuntimeException("session_id requis");

  if ($userId > 0) {
    $stmt = $pdo->prepare("SELECT id, title FROM conversations WHERE domaine_id=? AND session_id=? AND user_id=? LIMIT 1");
    $stmt->execute([$domaineId, $sessionId, $userId]);
  } else {
    // V1: si visitor_id est fourni, on sécurise. Sinon, on reste compatible.
    if ($visitorId !== '') {
      $stmt = $pdo->prepare("SELECT id, title FROM conversations WHERE domaine_id=? AND session_id=? AND visitor_id=? AND user_id IS NULL LIMIT 1");
      $stmt->execute([$domaineId, $sessionId, $visitorId]);
    } else {
      $stmt = $pdo->prepare("SELECT id, title FROM conversations WHERE domaine_id=? AND session_id=? LIMIT 1");
      $stmt->execute([$domaineId, $sessionId]);
    }
  }

  $conv = $stmt->fetch();
  if (!$conv) {
    echo json_encode(["ok" => true, "messages" => []], JSON_UNESCAPED_UNICODE);
    exit;
  }

  $conversationId = (int)$conv['id'];

  $stmt = $pdo->prepare("
    SELECT role, content, created_at
    FROM messages
    WHERE conversation_id = ?
    ORDER BY created_at ASC, id ASC
    LIMIT ?
  ");
  $stmt->bindValue(1, $conversationId, PDO::PARAM_INT);
  $stmt->bindValue(2, $limit, PDO::PARAM_INT);
  $stmt->execute();
  $msgs = $stmt->fetchAll();

  echo json_encode([
    "ok" => true,
    "conversation_id" => $conversationId,
    "title" => $conv['title'],
    "messages" => $msgs
  ], JSON_UNESCAPED_UNICODE);
  exit;

} catch (Throwable $e) {
  http_response_code(400);
  echo json_encode(["ok" => false, "error" => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}