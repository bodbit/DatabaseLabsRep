<?php
declare(strict_types=1);
$flashes = take_flash();
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle ?? 'Стрімінговий відеосервіс — CRUD') ?></title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 1080px; margin: 2rem auto; padding: 0 1rem; }
        nav { display: flex; gap: 1rem; flex-wrap: wrap; padding-bottom: 1rem; border-bottom: 1px solid #ddd; margin-bottom: 1.5rem; }
        table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
        th, td { border: 1px solid #ccc; padding: .5rem .75rem; text-align: left; }
        .flash-ok { background: #e6f7ed; border: 1px solid #2e7d32; padding: .75rem; margin-bottom: 1rem; }
        .flash-err { background: #fdecea; border: 1px solid #c62828; padding: .75rem; margin-bottom: 1rem; }
        .err { color: #c62828; font-size: .9rem; margin-top: .25rem; }
        .field { margin-bottom: 1rem; }
        label { display: block; font-weight: 600; margin-bottom: .25rem; }
        input, select { padding: .4rem .6rem; }
        .pagination a, .pagination strong { margin-right: .5rem; }
    </style>
</head>
<body>
<nav>
    <a href="/index.php">Головна</a>
    <a href="/Content/index.php">Відеоконтент (Content)</a>
    <a href="/SubscriptionPlan/index.php">Тарифний план (SubscriptionPlan)</a>
    <a href="/User/index.php">Користувачі (User)</a>
    <a href="/Subscription/index.php">Підписки (Subscription)</a>
    <a href="/WatchHistory/index.php">Історія переглядів (WatchHistory)</a>
</nav>

<?php foreach ($flashes as $f): ?>
    <div class="<?= $f['type'] === 'ok' ? 'flash-ok' : 'flash-err' ?>">
        <?= h($f['message']) ?>
    </div>
<?php endforeach; ?>