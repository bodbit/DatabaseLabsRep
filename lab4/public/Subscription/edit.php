<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/helpers.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    http_response_code(404);
    exit('404 — Підписку не знайдено.');
}

$stmt = db()->prepare('SELECT `id`, `user_id`, `plan_id`, `end_date` FROM `Subscription` WHERE `id` = ?');
$stmt->execute([$id]);
$sub = $stmt->fetch();

if (!$sub) {
    http_response_code(404);
    exit('404 — Підписку не знайдено.');
}

$pageTitle = 'Редагування підписки #' . $id;
$users = db()->query('SELECT `id`, `email` FROM `User` ORDER BY `email`')->fetchAll();
$plans = db()->query('SELECT `id`, `title`, `price` FROM `SubscriptionPlan` ORDER BY `title`')->fetchAll();

$data = [
    'user_id'  => (string)$sub['user_id'],
    'plan_id'  => (string)$sub['plan_id'],
    'end_date' => (string)$sub['end_date'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $data = [
        'user_id'  => trim((string)($_POST['user_id'] ?? '')),
        'plan_id'  => trim((string)($_POST['plan_id'] ?? '')),
        'end_date' => trim((string)($_POST['end_date'] ?? '')),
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

    if ($data['plan_id'] === '' || !ctype_digit($data['plan_id'])) {
        $errors['plan_id'] = 'Оберіть тарифний план.';
    } else {
        $chkP = db()->prepare('SELECT COUNT(*) FROM `SubscriptionPlan` WHERE `id` = ?');
        $chkP->execute([(int)$data['plan_id']]);
        if ((int)$chkP->fetchColumn() === 0) {
            $errors['plan_id'] = 'Тарифний план не знайдено.';
        }
    }

    $dt = DateTime::createFromFormat('Y-m-d', $data['end_date']);
    if (!$dt || $dt->format('Y-m-d') !== $data['end_date']) {
        $errors['end_date'] = 'Вкажіть дату у форматі РРРР-ММ-ДД.';
    }

    if (!$errors) {
        $upd = db()->prepare(
            'UPDATE `Subscription`
             SET `user_id` = :user_id, `plan_id` = :plan_id, `end_date` = :end_date
             WHERE `id` = :id'
        );
        $upd->execute([
            ':user_id'  => (int)$data['user_id'],
            ':plan_id'  => (int)$data['plan_id'],
            ':end_date' => $data['end_date'],
            ':id'       => $id,
        ]);
        flash('ok', 'Підписку оновлено.');
        redirect('index.php');
    }
}

require_once __DIR__ . '/../../src/header.php';
?>
<h1>Редагувати підписку #<?= (int)$id ?></h1>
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
        <label for="plan_id">Тарифний план</label>
        <select id="plan_id" name="plan_id">
            <option value="">— оберіть —</option>
            <?php foreach ($plans as $p): ?>
                <option value="<?= (int)$p['id'] ?>" <?= (string)$p['id'] === $data['plan_id'] ? 'selected' : '' ?>>
                    <?= h($p['title']) ?> (<?= (int)$p['price'] ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['plan_id'])): ?><div class="err"><?= h($errors['plan_id']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label for="end_date">Дата завершення</label>
        <input id="end_date" name="end_date" type="date" value="<?= h($data['end_date']) ?>">
        <?php if (isset($errors['end_date'])): ?><div class="err"><?= h($errors['end_date']) ?></div><?php endif; ?>
    </div>

    <button type="submit">Оновити</button>
    <a href="index.php">Назад</a>
</form>
<?php require_once __DIR__ . '/../../src/footer.php'; ?>