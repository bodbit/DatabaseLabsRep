<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

$pageTitle = 'Каталог контенту';
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$q = trim((string)($_GET['q'] ?? ''));

$whereParts = [];
$params = [];

if ($q !== '') {
    $like = '%' . $q . '%';

    if (ctype_digit($q)) {
        $whereParts[] = '`id` = :q_id';
        $params[':q_id'] = (int)$q;
    }

    $whereParts[] = 'LOWER(TRIM(`title`)) LIKE LOWER(:q_title)';
    $params[':q_title'] = $like;

    $whereParts[] = 'LOWER(TRIM(`genre`)) LIKE LOWER(:q_genre)';
    $params[':q_genre'] = $like;

    $whereParts[] = 'LOWER(TRIM(`age_rating`)) = LOWER(:q_rating)';
    $params[':q_rating'] = $q;

    if (preg_match('/^\d{1,4}$/', $q)) {
        if (strlen($q) === 4) {
            $whereParts[] = '`release_year` = :q_year_exact';
            $params[':q_year_exact'] = (int)$q;
        }
        $whereParts[] = 'CAST(`release_year` AS CHAR) LIKE :q_year_like';
        $params[':q_year_like'] = $like;
    }
}

$whereSql = $whereParts ? ('WHERE ' . implode(' OR ', $whereParts)) : '';

$countStmt = db()->prepare("SELECT COUNT(*) FROM `Content` {$whereSql}");
foreach ($params as $key => $val) {
    $countStmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$countStmt->execute();
$total = (int)$countStmt->fetchColumn();

$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT `id`, `title`, `genre`, `age_rating`, `release_year`
        FROM `Content`
        {$whereSql}
        ORDER BY `id` DESC
        LIMIT :limit OFFSET :offset";

$stmt = db()->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();

require_once __DIR__ . '/../../src/header.php';
?>
<h1>Контент (Content)</h1>

<form method="get">
    <input type="text" name="q" value="<?= h($q) ?>" placeholder="ID, назва, жанр, рейтинг або рік...">
    <button type="submit">Знайти</button>
    <?php if ($q !== ''): ?>
        <a href="index.php">Скинути</a>
    <?php endif; ?>
</form>

<p><a href="create.php">+ Додати контент</a></p>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Назва</th>
            <th>Жанр</th>
            <th>Віковий рейтинг</th>
            <th>Рік випуску</th>
            <th>Дії</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$items): ?>
        <tr><td colspan="6">Записів не знайдено.</td></tr>
    <?php endif; ?>
    <?php foreach ($items as $row): ?>
        <tr>
            <td><?= (int)$row['id'] ?></td>
            <td><?= h($row['title']) ?></td>
            <td><?= h($row['genre'] ?? '—') ?></td>
            <td><?= h($row['age_rating'] ?? '—') ?></td>
            <td><?= h((string)($row['release_year'] ?? '—')) ?></td>
            <td>
                <a href="edit.php?id=<?= (int)$row['id'] ?>">Редагувати</a>
                <form method="post" action="delete.php" style="display:inline"
                      onsubmit="return confirm('Видалити контент разом з історією переглядів?');">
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