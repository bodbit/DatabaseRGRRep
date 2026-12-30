<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/layout.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('405 - Дозволено лише POST.');
}

csrf_check();
logout_user();
flash('ok', 'Ви вийшли із системи.');
redirect('/index.php');