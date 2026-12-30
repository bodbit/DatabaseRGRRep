<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/layout.php';

$canManagePlans = has_role('admin');

$pageTitle = 'Тарифні плани';
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$q = trim((string)($_GET['q'] ?? ''));

$whereParts = [];
$params = [];

if ($q !== '') {
    $like = '%' . $q . '%';
    $whereParts[] = '`title` LIKE :q_title';
    $params[':q_title'] = $like;

    if (is_numeric($q)) {
        $whereParts[] = '`price` = :q_price';
        $params[':q_price'] = $q;
    }

    if (ctype_digit($q)) {
        $whereParts[] = '`id` = :q_id';
        $params[':q_id'] = (int)$q;
    }
}

$whereSql = $whereParts ? ('WHERE ' . implode(' OR ', $whereParts)) : '';

$countStmt = db()->prepare("SELECT COUNT(*) FROM `SubscriptionPlan` {$whereSql}");
foreach ($params as $key => $val) {
    $countStmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$countStmt->execute();
$total = (int)$countStmt->fetchColumn();

$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT `id`, `title`, `price`
        FROM `SubscriptionPlan`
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
$plans = $stmt->fetchAll();

require_once __DIR__ . '/../../src/header.php';
?>
<h1>Тарифні плани</h1>

<form method="get">
    <input type="text" name="q" value="<?= h($q) ?>" placeholder="Назва тарифу, ціна або ID...">
    <button type="submit">Знайти</button>
    <?php if ($q !== ''): ?>
        <a href="index.php">Скинути</a>
    <?php endif; ?>
</form>

<?php if ($canManagePlans): ?>
    <p><a href="create.php">+ Додати тариф</a></p>
<?php endif; ?>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Назва</th>
            <th>Ціна</th>
            <?php if ($canManagePlans): ?>
                <th>Дії</th>
            <?php endif; ?>
        </tr>
    </thead>
    <tbody>
    <?php if (!$plans): ?>
        <tr><td colspan="<?= $canManagePlans ? 4 : 3 ?>">Тарифних планів не знайдено.</td></tr>
    <?php endif; ?>
    <?php foreach ($plans as $row): ?>
        <tr>
            <td><?= (int)$row['id'] ?></td>
            <td><?= h($row['title'] ?? '—') ?></td>
            <td><?= h((string)($row['price'] ?? '—')) ?></td>
            <?php if ($canManagePlans): ?>
                <td>
                    <a href="edit.php?id=<?= (int)$row['id'] ?>">Редагувати</a>
                    <form method="post" action="delete.php" style="display:inline"
                          onsubmit="return confirm('Видалити тарифний план?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                        <button type="submit">Видалити</button>
                    </form>
                </td>
            <?php endif; ?>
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