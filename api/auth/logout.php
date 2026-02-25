<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
start_session_once();

$_SESSION = [];
session_destroy();

json_out(['ok'=>true]);