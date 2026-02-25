<?php
header('Content-Type: application/json; charset=utf-8');
echo $_SERVER['PHP_SELF'];echo '<br>'.$_SERVER['HTTP_HOST'];
#require_once __DIR__ . '/../src/db.php';
#require_once __DIR__ .'http://localhost/OPENAI_2026/chat_V22_je19-02-15h/src/db.php';
#include 'http://localhost/OPENAI_2026/chat_V22_je19-02-15h/src/db.php';
#require_once('../src/db.php');
include $_SERVER['DOCUMENT_ROOT'].'/OPENAI_2026/chat_V22_je19-02-15h/src/db.php';