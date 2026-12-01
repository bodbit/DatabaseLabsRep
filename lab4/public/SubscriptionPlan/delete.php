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
    flash('err', 'Некоректний ID тарифу.');
    redirect('index.php');
}

try {
    $stmt = db()->prepare('DELETE FROM `SubscriptionPlan` WHERE `id` = ?');
    $stmt->execute([$id]);
    flash('ok', 'Тарифний план видалено.');
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? null) === 1451) {
        flash('err', 'Не можливо видалити тарифний план, бо на нього посилаються записи в Підписки(Subscription).');
    } else {
        throw $e;
    }
}

redirect('index.php');