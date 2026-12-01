<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('405 — Дозволено лише POST.');
}

csrf_check();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    flash('err', 'Некоректний ID запису історії.');
    redirect('index.php');
}

$stmt = db()->prepare('DELETE FROM `WatchHistory` WHERE `id` = ?');
$stmt->execute([$id]);
flash('ok', 'Запис історії видалено.');
redirect('index.php');