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
    flash('err', 'Некоректний ID користувача.');
    redirect('index.php');
}

$pdo = db();

try {
    $pdo->beginTransaction();

    $pdo->prepare('DELETE FROM `WatchHistory` WHERE `user_id` = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM `Subscription` WHERE `user_id` = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM `User` WHERE `id` = ?')->execute([$id]);

    $pdo->commit();
    flash('ok', 'Користувача та пов’язані записи видалено.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('err', 'Видалення скасовано: ' . $e->getMessage());
}

redirect('index.php');