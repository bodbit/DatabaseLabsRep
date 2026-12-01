<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

$pageTitle = 'Історія переглядів';
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$q = trim((string)($_GET['q'] ?? ''));

$whereParts = [];
$params = [];

if ($q !== '') {
    $like = '%' . $q . '%';
    $whereParts[] = 'u.`email` LIKE :q_email';
    $params[':q_email'] = $like;

    $whereParts[] = 'c.`title` LIKE :q_title';
    $params[':q_title'] = $like;

    $whereParts[] = 'CAST(w.`watched_at` AS CHAR) LIKE :q_watched_at';
    $params[':q_watched_at'] = $like;

    if (ctype_digit($q)) {
        $whereParts[] = 'w.`id` = :q_id';
        $params[':q_id'] = (int)$q;
    }
}

$whereSql = $whereParts ? ('WHERE ' . implode(' OR ', $whereParts)) : '';

$countSql = "SELECT COUNT(*)
             FROM `WatchHistory` w
             LEFT JOIN `User` u ON u.`id` = w.`user_id`
             LEFT JOIN `Content` c ON c.`id` = w.`content_id`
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

$sql = "SELECT w.`id`, w.`user_id`, w.`content_id`, w.`watched_at`,
               u.`email` AS `user_email`,
               c.`title` AS `content_title`
        FROM `WatchHistory` w
        LEFT JOIN `User` u ON u.`id` = w.`user_id`
        LEFT JOIN `Content` c ON c.`id` = w.`content_id`
        {$whereSql}
        ORDER BY w.`id` DESC
        LIMIT :limit OFFSET :offset";

$stmt = db()->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$history = $stmt->fetchAll();

require_once __DIR__ . '/../../src/header.php';
?>
<h1>Історія переглядів (WatchHistory)</h1>

<form method="get">
    <input type="text" name="q" value="<?= h($q) ?>" placeholder="Email, назва контенту, дата або ID...">
    <button type="submit">Знайти</button>
    <?php if ($q !== ''): ?>
        <a href="index.php">Скинути</a>
    <?php endif; ?>
</form>

<p><a href="create.php">+ Додати запис</a></p>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Користувач</th>
            <th>Контент</th>
            <th>Час перегляду</th>
            <th>Дії</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$history): ?>
        <tr><td colspan="5">Записів не знайдено.</td></tr>
    <?php endif; ?>
    <?php foreach ($history as $row): ?>
        <tr>
            <td><?= (int)$row['id'] ?></td>
            <td><?= h($row['user_email'] ?? ('#' . (int)$row['user_id'])) ?></td>
            <td><?= h($row['content_title'] ?? ('#' . (int)$row['content_id'])) ?></td>
            <td><?= h($row['watched_at'] ?? '—') ?></td>
            <td>
                <a href="edit.php?id=<?= (int)$row['id'] ?>">Редагувати</a>
                <form method="post" action="delete.php" style="display:inline"
                      onsubmit="return confirm('Видалити запис з історії?');">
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