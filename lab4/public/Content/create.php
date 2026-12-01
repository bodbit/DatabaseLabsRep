<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/helpers.php';

$pageTitle = 'Додати контент';
$data = [
    'title'        => '',
    'genre'        => '',
    'age_rating'   => '',
    'release_year' => '',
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
        $errors['title'] = 'Вкажіть назву контенту (не може перевищувати 100 символів).';
    }
    if (mb_strlen($data['genre']) > 50) {
        $errors['genre'] = 'Вкажіть назву жанру (не може перевищувати 50 символів).';
    }
    if (mb_strlen($data['age_rating']) > 20) {
        $errors['age_rating'] = 'Вкажіть віковий рейтинг (не може перевищувати 20 символів).';
    }
    if ($data['release_year'] !== '') {
        if (!ctype_digit($data['release_year'])) {
            $errors['release_year'] = 'Вкажіть рік випуску (має бути цілим числом).';
        } else {
            $year = (int)$data['release_year'];
            if ($year < 1888 || $year > 2100) {
                $errors['release_year'] = 'Вкажіть коректний рік (1888–2100).';
            }
        }
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO `Content` (`title`, `genre`, `age_rating`, `release_year`)
                 VALUES (:title, :genre, :age_rating, :release_year)'
            );
            $stmt->execute([
                ':title'        => $data['title'],
                ':genre'        => $data['genre'] !== '' ? $data['genre'] : null,
                ':age_rating'   => $data['age_rating'] !== '' ? $data['age_rating'] : null,
                ':release_year' => $data['release_year'] !== '' ? (int)$data['release_year'] : null,
            ]);
            flash('ok', 'Контент додано (ID ' . db()->lastInsertId() . ').');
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
<h1>Додати контент</h1>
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
        <input id="age_rating" name="age_rating" type="text" value="<?= h($data['age_rating']) ?>" placeholder="PG-13, R...">
        <?php if (isset($errors['age_rating'])): ?><div class="err"><?= h($errors['age_rating']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label for="release_year">Рік випуску</label>
        <input id="release_year" name="release_year" type="number" value="<?= h($data['release_year']) ?>" placeholder="2024">
        <?php if (isset($errors['release_year'])): ?><div class="err"><?= h($errors['release_year']) ?></div><?php endif; ?>
    </div>

    <button type="submit">Зберегти</button>
    <a href="index.php">Назад</a>
</form>
<?php require_once __DIR__ . '/../../src/footer.php'; ?>