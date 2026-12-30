<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/layout.php';

$pageTitle = 'Стрімінговий відеосервіс';
$user = current_user();
$role = current_role();

require_once __DIR__ . '/../src/header.php';
?>
<h1>Стрімінговий відеосервіс</h1>
<p>Ви: <strong><?= h($role) ?></strong><?= $user ? ' (' . h($user['email']) . ')' : '' ?>.</p>
<p>Оберіть розділ:</p>
<ul class="cards">
    <li><a href="/Content/index.php">Каталог контенту</a></li>
    <li><a href="/SubscriptionPlan/index.php">Тарифні плани</a></li>

    <?php if (has_role('user', 'editor', 'admin')): ?>
        <li><a href="/WatchHistory/index.php">Історія переглядів</a></li>
        <li><a href="/Subscription/index.php">Підписки користувачів</a></li>
    <?php endif; ?>

    <?php if (has_role('admin')): ?>
        <li><a href="/User/index.php">Користувачі</a></li>
    <?php endif; ?>
    
    <?php if (has_role('editor', 'admin')): ?>
        <li><a href="/Reports/index.php">Звіти та аналітика (CSV)</a></li>
    <?php endif; ?>
</ul>

<?php if ($user === null): ?>
    <p>Для доступу до підписок та історії переглядів <a href="/login.php">увійдіть в обліковий запис</a>.</p>
<?php endif; ?>

<?php require_once __DIR__ . '/../src/footer.php'; ?>