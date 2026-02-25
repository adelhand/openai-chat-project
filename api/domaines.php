<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../src/db.php';

#include $_SERVER['DOCUMENT_ROOT'].'/OPENAI_2026/chat_V22_je19-02-15h/src/db.php';
try {
  $pdo = db();
  $rows = $pdo->query("
    SELECT id, code, nom
    FROM domaines
    WHERE is_active = 1
    ORDER BY nom ASC
  ")->fetchAll();

  echo json_encode(["ok" => true, "domaines" => $rows], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(["ok" => false, "error" => "Erreur serveur."], JSON_UNESCAPED_UNICODE);
}



