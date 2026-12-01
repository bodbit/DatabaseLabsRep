<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

$pageTitle = 'Підписки';
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$q = trim((string)($_GET['q'] ?? ''));

$whereParts = [];
$params = [];

if ($q !== '') {
    $like = '%' . $q . '%';
    $whereParts[] = 'u.`email` LIKE :q_email';
    $params[':q_email'] = $like;

    $whereParts[] = 'p.`title` LIKE :q_plan';
    $params[':q_plan'] = $like;

    $whereParts[] = 'CAST(s.`end_date` AS CHAR) LIKE :q_end_date';
    $params[':q_end_date'] = $like;

    if (ctype_digit($q)) {
        $whereParts[] = 's.`id` = :q_id';
        $params[':q_id'] = (int)$q;
    }
}

$whereSql = $whereParts ? ('WHERE ' . implode(' OR ', $whereParts)) : '';

$countSql = "SELECT COUNT(*)
             FROM `Subscription` s
             LEFT JOIN `User` u ON u.`id` = s.`user_id`
             LEFT JOIN `SubscriptionPlan` p ON p.`id` = s.`plan_id`
             {$whereSql}";
$countStmt = db()->prepare($countSql);
foreach ($params as $key => $val) {
    $countStmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$countStmt->execute();
$total = (int)$countStmt->fetchColumn();

$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT s.`id`, s.`user_id`, s.`plan_id`, s.`end_date`,
               u.`email` AS `user_email`,
               p.`title` AS `plan_title`
        FROM `Subscription` s
        LEFT JOIN `User` u ON u.`id` = s.`user_id`
        LEFT JOIN `SubscriptionPlan` p ON p.`id` = s.`plan_id`
        {$whereSql}
        ORDER BY s.`id` DESC
        LIMIT :limit OFFSET :offset";

$stmt = db()->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$subscriptions = $stmt->fetchAll();

require_once __DIR__ . '/../../src/header.php';
?>
<h1>Підписки (Subscription)</h1>

<form method="get">
    <input type="text" name="q" value="<?= h($q) ?>" placeholder="Email, тариф, дата завершення або ID...">
    <button type="submit">Знайти</button>
    <?php if ($q !== ''): ?>
        <a href="index.php">Скинути</a>
    <?php endif; ?>
</form>

<p><a href="create.php">+ Додати підписку</a></p>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Користувач</th>
            <th>Тариф</th>
            <th>Діє до</th>
            <th>Дії</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$subscriptions): ?>
        <tr><td colspan="5">Підписок не знайдено.</td></tr>
    <?php endif; ?>
    <?php foreach ($subscriptions as $row): ?>
        <tr>
            <td><?= (int)$row['id'] ?></td>
            <td><?= h($row['user_email'] ?? ('#' . (int)$row['user_id'])) ?></td>
            <td><?= h($row['plan_title'] ?? ('#' . (int)$row['plan_id'])) ?></td>
            <td><?= h($row['end_date'] ?? '—') ?></td>
            <td>
                <a href="edit.php?id=<?= (int)$row['id'] ?>">Редагувати</a>
                <form method="post" action="delete.php" style="display:inline"
                      onsubmit="return confirm('Видалити підписку?');">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                    <button type="submit">Видалити</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php if ($pages > 1): ?>
    <div class="pagination">
        <?php for ($p = 1; $p <= $pages; $p++): ?>
            <?php if ($p === $page): ?>
                <strong><?= $p ?></strong>
            <?php else: ?>
                <a href="?page=<?= $p ?>&amp;q=<?= urlencode($q) ?>"><?= $p ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>