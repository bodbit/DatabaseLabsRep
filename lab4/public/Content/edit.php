<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/helpers.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    http_response_code(404);
    exit('404 — Контент не знайдено.');
}

$stmt = db()->prepare('SELECT * FROM `Content` WHERE `id` = ?');
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    exit('404 — Контент не знайдено.');
}

$pageTitle = 'Редагування контенту #' . $id;
$data = [
    'title'        => (string)$row['title'],
    'genre'        => (string)($row['genre'] ?? ''),
    'age_rating'   => (string)($row['age_rating'] ?? ''),
    'release_year' => $row['release_year'] !== null ? (string)$row['release_year'] : '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $data = [
        'title'        => trim((string)($_POST['title'] ?? '')),
        'genre'        => trim((string)($_POST['genre'] ?? '')),
        'age_rating'   => trim((string)($_POST['age_rating'] ?? '')),
        'release_year' => trim((string)($_POST['release_year'] ?? '')),
    ];

    if ($data['title'] === '' || mb_strlen($data['title']) > 100) {
        $errors['title'] = 'Назва контенту (не може перевищувати 100 символів).';
    }
    if (mb_strlen($data['genre']) > 50) {
        $errors['genre'] = 'Назва жанру (не може перевищувати 50 символів).';
    }
    if (mb_strlen($data['age_rating']) > 20) {
        $errors['age_rating'] = 'Віковий рейтинг (не може перевищувати 20 символів).';
    }
    if ($data['release_year'] !== '') {
        if (!ctype_digit($data['release_year'])) {
            $errors['release_year'] = 'Рік випуску (має бути цілим числом).';
        } else {
            $year = (int)$data['release_year'];
            if ($year < 1888 || $year > 2100) {
                $errors['release_year'] = 'Вкажіть коректний рік (1888–2100).';
            }
        }
    }

    if (!$errors) {
        try {
            $upd = db()->prepare(
                'UPDATE `Content`
                 SET `title` = :title, `genre` = :genre, `age_rating` = :age_rating, `release_year` = :release_year
                 WHERE `id` = :id'
            );
            $upd->execute([
                ':title'        => $data['title'],
                ':genre'        => $data['genre'] !== '' ? $data['genre'] : null,
                ':age_rating'   => $data['age_rating'] !== '' ? $data['age_rating'] : null,
                ':release_year' => $data['release_year'] !== '' ? (int)$data['release_year'] : null,
                ':id'           => $id,
            ]);
            flash('ok', 'Зміни збережено.');
            redirect('index.php');
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                $errors['title'] = 'Такий запис уже існує.';
            } else {
                throw $e;
            }
        }
    }
}

require_once __DIR__ . '/../../src/header.php';
?>
<h1>Редагувати контент #<?= (int)$id ?></h1>
<form method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

    <div class="field">
        <label for="title">Назва</label>
        <input id="title" name="title" type="text" value="<?= h($data['title']) ?>">
        <?php if (isset($errors['title'])): ?><div class="err"><?= h($errors['title']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label for="genre">Жанр</label>
        <input id="genre" name="genre" type="text" value="<?= h($data['genre']) ?>">
        <?php if (isset($errors['genre'])): ?><div class="err"><?= h($errors['genre']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label for="age_rating">Віковий рейтинг</label>
        <input id="age_rating" name="age_rating" type="text" value="<?= h($data['age_rating']) ?>">
        <?php if (isset($errors['age_rating'])): ?><div class="err"><?= h($errors['age_rating']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label for="release_year">Рік випуску</label>
        <input id="release_year" name="release_year" type="number" value="<?= h($data['release_year']) ?>">
        <?php if (isset($errors['release_year'])): ?><div class="err"><?= h($errors['release_year']) ?></div><?php endif; ?>
    </div>

    <button type="submit">Оновити</button>
    <a href="index.php">Назад</a>
</form>
<?php require_once __DIR__ . '/../../src/footer.php'; ?>