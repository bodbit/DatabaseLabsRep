<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/helpers.php';

$pageTitle = 'Новий запис перегляду';
$users = db()->query('SELECT `id`, `email` FROM `User` ORDER BY `email`')->fetchAll();
$contents = db()->query('SELECT `id`, `title` FROM `Content` ORDER BY `title`')->fetchAll();

$data = [
    'user_id'    => '',
    'content_id' => '',
    'watched_at' => date('Y-m-d H:i:s'),
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $data = [
        'user_id'    => trim((string)($_POST['user_id'] ?? '')),
        'content_id' => trim((string)($_POST['content_id'] ?? '')),
        'watched_at' => trim((string)($_POST['watched_at'] ?? '')),
    ];

    if ($data['user_id'] === '' || !ctype_digit($data['user_id'])) {
        $errors['user_id'] = 'Оберіть користувача.';
    } else {
        $chkU = db()->prepare('SELECT COUNT(*) FROM `User` WHERE `id` = ?');
        $chkU->execute([(int)$data['user_id']]);
        if ((int)$chkU->fetchColumn() === 0) {
            $errors['user_id'] = 'Користувача не знайдено.';
        }
    }

    if ($data['content_id'] === '' || !ctype_digit($data['content_id'])) {
        $errors['content_id'] = 'Оберіть контент.';
    } else {
        $chkC = db()->prepare('SELECT COUNT(*) FROM `Content` WHERE `id` = ?');
        $chkC->execute([(int)$data['content_id']]);
        if ((int)$chkC->fetchColumn() === 0) {
            $errors['content_id'] = 'Контент не знайдено.';
        }
    }

    if ($data['watched_at'] === '') {
        $data['watched_at'] = date('Y-m-d H:i:s');
    }
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $data['watched_at']);
    if (!$dt || $dt->format('Y-m-d H:i:s') !== $data['watched_at']) {
        $errors['watched_at'] = 'Формат дати й часу має бути РРРР-ММ-ДД ГГ:ХХ:СС.';
    }

    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO `WatchHistory` (`user_id`, `content_id`, `watched_at`)
             VALUES (:user_id, :content_id, :watched_at)'
        );
        $stmt->execute([
            ':user_id'    => (int)$data['user_id'],
            ':content_id' => (int)$data['content_id'],
            ':watched_at' => $data['watched_at'],
        ]);
        flash('ok', 'Запис перегляду додано.');
        redirect('index.php');
    }
}

require_once __DIR__ . '/../../src/header.php';
?>
<h1>Додати запис перегляду</h1>
<form method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

    <div class="field">
        <label for="user_id">Користувач</label>
        <select id="user_id" name="user_id">
            <option value="">— оберіть —</option>
            <?php foreach ($users as $u): ?>
                <option value="<?= (int)$u['id'] ?>" <?= (string)$u['id'] === $data['user_id'] ? 'selected' : '' ?>>
                    <?= h($u['email']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['user_id'])): ?><div class="err"><?= h($errors['user_id']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label for="content_id">Контент</label>
        <select id="content_id" name="content_id">
            <option value="">— оберіть —</option>
            <?php foreach ($contents as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (string)$c['id'] === $data['content_id'] ? 'selected' : '' ?>>
                    <?= h($c['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['content_id'])): ?><div class="err"><?= h($errors['content_id']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label for="watched_at">Дата та час перегляду (РРРР-ММ-ДД ГГ:ХХ:СС)</label>
        <input id="watched_at" name="watched_at" type="text" value="<?= h($data['watched_at']) ?>">
        <?php if (isset($errors['watched_at'])): ?><div class="err"><?= h($errors['watched_at']) ?></div><?php endif; ?>
    </div>

    <button type="submit">Зберегти</button>
    <a href="index.php">Назад</a>
</form>
<?php require_once __DIR__ . '/../../src/footer.php'; ?>