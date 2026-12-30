<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/layout.php';

if (current_user() !== null) {
    redirect('/index.php');
}

$pageTitle = 'Вхід в систему';
$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Вкажіть коректний email.';
    }
    if ($password === '') {
        $errors['password'] = 'Вкажіть пароль.';
    }

    if (!$errors) {
        $normalizedEmail = mb_strtolower($email);
        $blockedSeconds = login_rate_limit_check($normalizedEmail);

        if ($blockedSeconds !== null) {
            $minutes = intdiv($blockedSeconds, 60);
            $seconds = $blockedSeconds % 60;
            $errors['auth'] = sprintf(
                'Забагато невдалих спроб входу. Обліковий запис тимчасово заблоковано - спробуйте ще раз через %d хв %02d с.',
                $minutes,
                $seconds
            );
        } elseif (login_user($email, $password)) {
            flash('ok', 'Вхід виконано успішно.');
            redirect('/index.php');
        } else {
  
            $blockedAfter = login_rate_limit_check($normalizedEmail);
            if ($blockedAfter !== null) {
                $errors['auth'] = 'Перевищено кількість спроб входу (5 із 5). Спробуйте ще раз через 5 хвилин.';
            } else {
                $errors['auth'] = 'Невірний email або пароль.';
            }
        }
    }
}

require_once __DIR__ . '/../src/header.php';
?>
<h1>Вхід</h1>

<?php if (isset($errors['auth'])): ?>
    <div class="flash-err"><?= h($errors['auth']) ?></div>
<?php endif; ?>

<form method="post" novalidate>
    <?= csrf_field() ?>

    <div class="field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="<?= h($email) ?>" required>
        <?php if (isset($errors['email'])): ?><div class="err"><?= h($errors['email']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label for="password">Пароль</label>
        <input id="password" name="password" type="password" required>
        <?php if (isset($errors['password'])): ?><div class="err"><?= h($errors['password']) ?></div><?php endif; ?>
    </div>

    <p>Після 5 невдалих спроб входу доступ тимчасово блокується на 5 хвилин.</p>

    <button type="submit">Увійти</button>
    <a href="/index.php">На головну</a>
</form>

<?php require_once __DIR__ . '/../src/footer.php'; ?>