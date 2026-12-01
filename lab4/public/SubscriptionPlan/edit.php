<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/helpers.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    http_response_code(404);
    exit('404 — Тариф не знайдено.');
}

$stmt = db()->prepare('SELECT `id`, `title`, `price` FROM `SubscriptionPlan` WHERE `id` = ?');
$stmt->execute([$id]);
$plan = $stmt->fetch();

if (!$plan) {
    http_response_code(404);
    exit('404 — Тариф не знайдено.');
}

$pageTitle = 'Редагування тарифу #' . $id;
$data = [
    'title' => (string)$plan['title'],
    'price' => (string)$plan['price'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $data = [
        'title' => trim((string)($_POST['title'] ?? '')),
        'price' => trim((string)($_POST['price'] ?? '')),
    ];

    if ($data['title'] === '' || mb_strlen($data['title']) > 50) {
        $errors['title'] = 'Вкажіть назву тарифу (до 50 символів).';
    }

    if ($data['price'] === '' || !ctype_digit($data['price'])) {
        $errors['price'] = 'Вкажіть вартість (ціле число >= 0).';
    }

    if (!$errors) {
        try {
            $upd = db()->prepare(
                'UPDATE `SubscriptionPlan` SET `title` = :title, `price` = :price WHERE `id` = :id'
            );
            $upd->execute([
                ':title' => $data['title'],
                ':price' => (int)$data['price'],
                ':id'    => $id,
            ]);
            flash('ok', 'Тариф оновлено.');
            redirect('index.php');
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                $errors['title'] = 'Тариф із такою назвою вже існує.';
            } else {
                throw $e;
            }
        }
    }
}

require_once __DIR__ . '/../../src/header.php';
?>
<h1>Редагувати тариф #<?= (int)$id ?></h1>
<form method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

    <div class="field">
        <label for="title">Назва</label>
        <input id="title" name="title" type="text" value="<?= h($data['title']) ?>">
        <?php if (isset($errors['title'])): ?><div class="err"><?= h($errors['title']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label for="price">Вартість</label>
        <input id="price" name="price" type="number" min="0" value="<?= h($data['price']) ?>">
        <?php if (isset($errors['price'])): ?><div class="err"><?= h($errors['price']) ?></div><?php endif; ?>
    </div>

    <button type="submit">Оновити</button>
    <a href="index.php">Назад</a>
</form>
<?php require_once __DIR__ . '/../../src/footer.php'; ?>