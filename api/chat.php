<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/openai.php';
require_once __DIR__ . '/../src/utils.php';

function uuid_v4(): string {
  $data = random_bytes(16);
  $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
  $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
  return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

try {
  // Session (V2)
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }
  $user = $_SESSION['user'] ?? null;
  $userId = $user ? (int)($user['id'] ?? 0) : 0;

  // 1) Lire JSON
  $bodyRaw = file_get_contents('php://input');
  $body = json_decode($bodyRaw, true);
  if (!is_array($body)) throw new RuntimeException("JSON invalide.");

  $domaineId = (int)($body['domaine_id'] ?? 0);
  $sessionId = trim((string)($body['session_id'] ?? ''));
  $message   = trim((string)($body['message'] ?? ''));

  // visitor_id seulement si pas connecté
  $visitorId = trim((string)($body['visitor_id'] ?? ''));

  if ($domaineId <= 0) throw new RuntimeException("domaine_id requis.");
  if ($message === '') throw new RuntimeException("message requis.");
  if ($sessionId === '') $sessionId = uuid_v4();

  if ($userId <= 0 && $visitorId === '') {
    throw new RuntimeException("visitor_id requis (visiteur anonyme).");
  }

  // 2) DB + domaine
  $pdo = db();

  $stmt = $pdo->prepare("SELECT * FROM domaines WHERE id = ? AND is_active = 1 LIMIT 1");
  $stmt->execute([$domaineId]);
  $domaine = $stmt->fetch();
  if (!$domaine) throw new RuntimeException("Domaine introuvable/inactif.");

  // 3) Transaction courte (on écrit d’abord, puis appel OpenAI/mock hors transaction)
  $pdo->beginTransaction();

  // 3.1) Trouver conversation selon le mode
  if ($userId > 0) {
    $stmt = $pdo->prepare("SELECT id, title FROM conversations WHERE domaine_id=? AND session_id=? AND user_id=? LIMIT 1");
    $stmt->execute([$domaineId, $sessionId, $userId]);
  } else {
    $stmt = $pdo->prepare("SELECT id, title FROM conversations WHERE domaine_id=? AND session_id=? AND visitor_id=? LIMIT 1");
    $stmt->execute([$domaineId, $sessionId, $visitorId]);
  }
  $conv = $stmt->fetch();

  if ($conv) {
    $conversationId = (int)$conv['id'];
    $pdo->prepare("UPDATE conversations SET last_seen_at = CURRENT_TIMESTAMP, last_activity_at = CURRENT_TIMESTAMP WHERE id = ?")
        ->execute([$conversationId]);
  } else {
    // Insert conversation
    $stmt = $pdo->prepare("
      INSERT INTO conversations (domaine_id, title, session_id, visitor_id, user_id, created_at, updated_at, last_seen_at, last_activity_at)
      VALUES (?, NULL, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
    ");
    $stmt->execute([
      $domaineId,
      $sessionId,
      ($userId > 0 ? ($visitorId !== '' ? $visitorId : null) : $visitorId),
      ($userId > 0 ? $userId : null),
    ]);
    $conversationId = (int)$pdo->lastInsertId();
    $conv = ['id' => $conversationId, 'title' => null];
  }

  // 3.2) message user
  $pdo->prepare("INSERT INTO messages (conversation_id, role, content) VALUES (?, 'user', ?)")
      ->execute([$conversationId, $message]);

  // 3.3) Title auto si vide
  if (empty($conv['title'])) {
    if (!function_exists('title_from_text')) {
      throw new RuntimeException("utils.php non chargé ou fonction title_from_text absente");
    }
    $title = title_from_text($message);
    $pdo->prepare("UPDATE conversations SET title = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
        ->execute([$title, $conversationId]);
    $conv['title'] = $title;
  }

  // 3.4) Contexte (10 derniers)
  $stmt = $pdo->prepare("
    SELECT role, content
    FROM messages
    WHERE conversation_id = ?
    ORDER BY created_at DESC, id DESC
    LIMIT 10
  ");
  $stmt->execute([$conversationId]);
  $rows = array_reverse($stmt->fetchAll());

  $pdo->commit();

  // 4) Appel assistant (OpenAI ou MOCK)
  $input = [];
  $input[] = ["role" => "system", "content" => $domaine['system_prompt']];

  foreach ($rows as $r) {
    $input[] = ["role" => $r['role'], "content" => $r['content']];
  }

  $mode = $_ENV['CHAT_MODE'] ?? getenv('CHAT_MODE') ?: 'openai';

  if ($mode === 'mock') {
    if (!function_exists('mock_reply')) {
      // fallback simple si mock_reply non présent
      $assistantText = "🧪 MOCK actif. Message reçu : \"{$message}\"";
    } else {
      $assistantText = mock_reply($message, $conv['title'] ?? null);
    }
  } else {
    $payload = [
      "model" => $domaine['model'],
      "input" => $input,
      "temperature" => (float)$domaine['temperature'],
      "max_output_tokens" => (int)$domaine['max_output_tokens'],
    ];

    $resp = openai_response($payload);
    $assistantText = (string)extract_output_text($resp);
  }

  $assistantText = trim($assistantText);
  if ($assistantText === '') throw new RuntimeException("Réponse assistant vide.");

  // 5) Stocker msg assistant + update activité
  $pdo->prepare("INSERT INTO messages (conversation_id, role, content) VALUES (?, 'assistant', ?)")
      ->execute([$conversationId, $assistantText]);

  $pdo->prepare("UPDATE conversations SET last_activity_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
      ->execute([$conversationId]);

  echo json_encode([
    "ok" => true,
    "session_id" => $sessionId,
    "conversation_id" => $conversationId,
    "title" => $conv['title'] ?? null,
    "assistant" => $assistantText,
  ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  http_response_code(400);
  echo json_encode(["ok" => false, "error" => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}