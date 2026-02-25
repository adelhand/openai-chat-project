<?php 

function title_from_text(string $text, int $maxLen = 60): string {
  $text = trim(preg_replace('/\s+/', ' ', $text));
  $text = preg_replace('/[^\p{L}\p{N}\s\-\',\.\!\?]/u', '', $text); // nettoie
  if ($text === '') return 'Nouvelle conversation';

  // retire les salutations simples
  $lower = mb_strtolower($text, 'UTF-8');
  $lower = preg_replace('/^(bonjour|salut|hello|bonsoir)\b\s*[,!.\-]?\s*/u', '', $lower);
  $clean = trim($lower);
  if ($clean === '') $clean = 'Nouvelle conversation';

  // 1ère phrase
  $parts = preg_split('/[\.!\?]/u', $clean);
  $candidate = trim($parts[0] ?? $clean);

  // limite longueur
  if (mb_strlen($candidate, 'UTF-8') > $maxLen) {
    $candidate = mb_substr($candidate, 0, $maxLen, 'UTF-8');
    $candidate = rtrim($candidate, " ,.-");
    $candidate .= '…';
  }

  // capitalise
  $candidate = mb_strtoupper(mb_substr($candidate, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($candidate, 1, null, 'UTF-8');
  return $candidate;
}


// reponse bidon
function mock_reply(string $userMessage, ?string $title = null): string {
  $msg = trim($userMessage);

  // commandes de test (optionnel mais super utile)
  if (stripos($msg, '#error') !== false) {
    throw new RuntimeException("MOCK: erreur simulée");
  }
  if (stripos($msg, '#slow') !== false) {
    usleep(1500000); // 1.5s
  }

  // réponses “réalistes” simples
  $samples = [
    "🧪 Mode DEV (MOCK). J’ai bien reçu : \"$msg\".\nDites-moi ce que vous voulez tester (liste, historique, titres, erreurs…).",
    "✅ MOCK actif. Votre message : \"$msg\".\nJe peux simuler une réponse longue si vous tapez #slow, ou une erreur avec #error.",
    "🤖 Réponse simulée. On est en train de valider l’UX (typing, scroll, historique). Votre texte : \"$msg\"."
  ];

  // petit contexte
  $prefix = $title ? "📌 Conversation: {$title}\n\n" : "";

  return $prefix . $samples[array_rand($samples)];
}

?>