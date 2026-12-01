<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/helpers.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    http_response_code(404);
    exit('404 — Користувача не знайдено.');
}

$stmt = db()->prepare('SELECT `id`, `email`, `password` FROM `User` WHERE `id` = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    exit('404 — Користувача не знайдено.');
}

$pageTitle = 'Редагування користувача #' . $id;
$data = [
    'email'    => (string)$user['email'],
    'password' => (string)$user['password'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $data = [
        'email'    => trim((string)($_POST['email'] ?? '')),
        'password' => (string)($_POST['password'] ?? ''),
    ];

    if ($data['email'] === '' || mb_strlen($data['email']) > 50 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Вкажіть email (до 50 символів).';
    }

    if ($data['password'] === '' || mb_strlen($data['password']) < 8 || mb_strlen($data['password']) > 15) {
        $errors['password'] = 'Вкажіть пароль (від 8 до 15 символів).';
    }

    if (!$errors) {
        try {
            $upd = db()->prepare(
                'UPDATE `User` SET `email` = :email, `password` = :password WHERE `id` = :id'
            );
            $upd->execute([
                ':email'    => $data['email'],
                ':password' => $data['password'],
                ':id'       => $id,
            ]);
            flash('ok', 'Дані користувача оновлено.');
            redirect('index.php');
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                $errors['email'] = 'Користувач з таким email уже існує.';
            } else {
                throw $e;
            }
        }
    }
}

require_once __DIR__ . '/../../src/header.php';
?>
<h1>Редагувати користувача #<?= (int)$id ?></h1>
<form method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

    <div class="field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="<?= h($data['email']) ?>">
        <?php if (isset($errors['email'])): ?><div class="err"><?= h($errors['email']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label for="password">Пароль (від 8 до 15 символів)</label>
        <input id="password" name="password" type="text" minlength="8" maxlength="15" value="<?= h($data['password']) ?>">
        <?php if (isset($errors['password'])): ?><div class="err"><?= h($errors['password']) ?></div><?php endif; ?>
    </div>

    <button type="submit">Оновити</button>
    <a href="index.php">Назад</a>
</form>
<?php require_once __DIR__ . '/../../src/footer.php'; ?>