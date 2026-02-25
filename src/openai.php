<?php
// src/openai.php
require_once __DIR__ . '/db.php'; // contient loadEnv() + env()

function openai_key(): string
{
    $key = env('OPENAI_API_KEY');
    if (!$key) {
        throw new RuntimeException("OPENAI_API_KEY manquante dans .env");
    }
    return $key;
}

function openai_response(array $payload): array
{
    $apiKey = openai_key();

    $ch = curl_init('https://api.openai.com/v1/responses');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => 30,
    ]);

    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) throw new RuntimeException("cURL error: $err");

    $data = json_decode($raw, true);
    if (!is_array($data)) throw new RuntimeException("Réponse OpenAI non JSON (HTTP $code): $raw");

    if ($code >= 400) {
        $msg = $data['error']['message'] ?? "OpenAI HTTP $code";
        throw new RuntimeException($msg);
    }

    return $data;
}

function extract_output_text(array $resp): string
{
    $out = [];
    foreach (($resp['output'] ?? []) as $item) {
        if (($item['type'] ?? null) !== 'message') continue;
        foreach (($item['content'] ?? []) as $c) {
            if (($c['type'] ?? null) === 'output_text' && isset($c['text'])) {
                $out[] = $c['text'];
            }
        }
    }
    $text = trim(implode("\n", $out));
    return $text !== '' ? $text : "Désolé, je n’ai pas pu générer une réponse.";
}
