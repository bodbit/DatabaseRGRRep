<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/layout.php';
require_role('user', 'editor', 'admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('405 - Дозволено лише POST.');
}

csrf_check();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    flash('err', 'Некоректний ID запису історії.');
    redirect('index.php');
}

$canManageAll = has_role('editor', 'admin');
$currentUser = current_user();
$currentUserId = (int)($currentUser['id'] ?? 0);

$chk = db()->prepare('SELECT `user_id` FROM `WatchHistory` WHERE `id` = ?');
$chk->execute([$id]);
$row = $chk->fetch();

if (!$row) {
    flash('err', 'Запис історії не знайдено.');
    redirect('index.php');
}

if (!$canManageAll && (int)$row['user_id'] !== $currentUserId) {
    http_response_code(403);
    exit('403 - Недостатньо прав для видалення цього запису.');
}

$stmt = db()->prepare('DELETE FROM `WatchHistory` WHERE `id` = ?');
$stmt->execute([$id]);
flash('ok', 'Запис історії видалено.');
redirect('index.php');