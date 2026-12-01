<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/helpers.php';

$pageTitle = 'Стрімінговий відеосервіс';
require_once __DIR__ . '/../src/header.php';
?>
<h1>Керування БД стрімінгового відеосервісу </h1>
<p>Оберіть сутність для перегляду, створення, редагування та видалення записів:</p>
<ul>
    <li><a href="/User/index.php">Користувачі (User)</a></li>
    <li><a href="/Content/index.php">Каталог контенту (Content)</a></li>
    <li><a href="/SubscriptionPlan/index.php">Тарифні плани (SubscriptionPlan)</a></li>
    <li><a href="/Subscription/index.php">Підписки користувачів (Subscription)</a></li>
    <li><a href="/WatchHistory/index.php">Історія переглядів (WatchHistory)</a></li>
</ul>
<?php require_once __DIR__ . '/../src/footer.php'; ?>