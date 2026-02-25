<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
$u = current_user();
json_out(['ok'=>true,'user'=>$u]); // user = null si visitor