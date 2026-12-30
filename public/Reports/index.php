<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/layout.php';

require_role('editor', 'admin');

$pageTitle = 'Звіти та аналітика';
$pdo = db();

$genres = $pdo->query(
    'SELECT DISTINCT `genre` FROM `Content` WHERE `genre` IS NOT NULL AND `genre` <> "" ORDER BY `genre`'
)->fetchAll(PDO::FETCH_COLUMN);

$genre = trim((string)($_GET['genre'] ?? ''));
if ($genre !== '' && !in_array($genre, $genres, true)) {
    $genre = '';
}

$dateFrom = trim((string)($_GET['date_from'] ?? ''));
$dateTo   = trim((string)($_GET['date_to'] ?? ''));
$dateErrors = [];

$isValidDate = static function (string $d): bool {
    if ($d === '') {
        return true;
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $d);
    return $dt !== false && $dt->format('Y-m-d') === $d;
};

if (!$isValidDate($dateFrom)) {
    $dateErrors[] = 'Некоректна дата «Від».';
    $dateFrom = '';
}
if (!$isValidDate($dateTo)) {
    $dateErrors[] = 'Некоректна дата «До».';
    $dateTo = '';
}
if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
    $dateErrors[] = 'Дата «Від» не може бути пізнішою за дату «До».';
    $dateFrom = '';
    $dateTo = '';
}

$whereParts = [];
$params = [];

if ($genre !== '') {
    $whereParts[] = 'c.`genre` = :genre';
    $params[':genre'] = $genre;
}
if ($dateFrom !== '') {
    $whereParts[] = 'w.`watched_at` >= :date_from';
    $params[':date_from'] = $dateFrom . ' 00:00:00';
}
if ($dateTo !== '') {
    $whereParts[] = 'w.`watched_at` <= :date_to';
    $params[':date_to'] = $dateTo . ' 23:59:59';
}
$whereSql = $whereParts ? ('WHERE ' . implode(' AND ', $whereParts)) : '';

$topSql = "
    SELECT c.`id`, c.`title`, c.`genre`, c.`release_year`,
           COUNT(w.`id`) AS `views_count`,
           COUNT(DISTINCT w.`user_id`) AS `unique_viewers`
    FROM `Content` c
    LEFT JOIN `WatchHistory` w ON w.`content_id` = c.`id`
    {$whereSql}
    GROUP BY c.`id`, c.`title`, c.`genre`, c.`release_year`
    ORDER BY `views_count` DESC, c.`title` ASC
    LIMIT 15
";
$topStmt = $pdo->prepare($topSql);
$topStmt->execute($params);
$topContent = $topStmt->fetchAll();

if (($_GET['export'] ?? '') === 'csv') {
    $csvSafe = static function (string|int|float|null $val): string {
        $s = (string)($val ?? '');
        if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $s;
        }
        return $s;
    };

    $filename = 'report_top_content_' . date('Y-m-d') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    $out = fopen('php://output', 'wb');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['ID', 'Назва', 'Жанр', 'Рік випуску', 'Перегляди', 'Унікальні глядачі'], ';');
    foreach ($topContent as $row) {
        fputcsv($out, [
            $csvSafe($row['id']),
            $csvSafe($row['title']),
            $csvSafe($row['genre']),
            $csvSafe($row['release_year']),
            $csvSafe($row['views_count']),
            $csvSafe($row['unique_viewers']),
        ], ';');
    }
    fclose($out);
    exit;
}

$kpi = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM `User`) AS `total_users`,
        (SELECT COUNT(*) FROM `Content`) AS `total_content`,
        (SELECT COUNT(*) FROM `Subscription` WHERE `end_date` >= CURDATE()) AS `active_subs`,
        (SELECT COALESCE(SUM(p.`price`), 0)
           FROM `Subscription` s
           JOIN `SubscriptionPlan` p ON p.`id` = s.`plan_id`
          WHERE s.`end_date` >= CURDATE()) AS `active_revenue`,
        (SELECT COUNT(*) FROM `WatchHistory`) AS `total_views`
")->fetch();

$plansStats = $pdo->query("
    SELECT p.`title`, p.`price`,
           COUNT(s.`id`) AS `total_subs`,
           SUM(CASE WHEN s.`end_date` >= CURDATE() THEN 1 ELSE 0 END) AS `active_subs`,
           COALESCE(SUM(CASE WHEN s.`end_date` >= CURDATE() THEN p.`price` ELSE 0 END), 0) AS `active_sum`
    FROM `SubscriptionPlan` p
    LEFT JOIN `Subscription` s ON s.`plan_id` = p.`id`
    GROUP BY p.`id`, p.`title`, p.`price`
    ORDER BY `active_sum` DESC, p.`title` ASC
")->fetchAll();

$inactiveUsers = $pdo->query("
    SELECT u.`id`, u.`email`,
           (SELECT MAX(w.`watched_at`) FROM `WatchHistory` w WHERE w.`user_id` = u.`id`) AS `last_watch`
    FROM `User` u
    WHERE NOT EXISTS (
        SELECT 1 FROM `Subscription` s
        WHERE s.`user_id` = u.`id` AND s.`end_date` >= CURDATE()
    )
    ORDER BY u.`id` ASC
    LIMIT 15
")->fetchAll();

$csvQuery = http_build_query([
    'genre'     => $genre,
    'date_from' => $dateFrom,
    'date_to'   => $dateTo,
    'export'    => 'csv',
]);

require_once __DIR__ . '/../../src/header.php';
?>
<h1>Звіти та аналітика</h1>

<?php foreach ($dateErrors as $err): ?>
    <div class="flash-err"><?= h($err) ?></div>
<?php endforeach; ?>

<section class="field">
    <p>
        <strong>Користувачів:</strong> <?= h($kpi['total_users']) ?> |
        <strong>Контенту:</strong> <?= h($kpi['total_content']) ?> |
        <strong>Усього переглядів:</strong> <?= h($kpi['total_views']) ?> |
        <strong>Активних підписок:</strong> <?= h($kpi['active_subs']) ?> |
        <strong>Вартість активних підписок:</strong> <?= h($kpi['active_revenue']) ?> грн
    </p>
</section>

<form method="get" class="field">
    <label for="genre">Жанр</label>
    <select id="genre" name="genre">
        <option value="">Всі жанри</option>
        <?php foreach ($genres as $g): ?>
            <option value="<?= h($g) ?>" <?= $genre === $g ? 'selected' : '' ?>><?= h($g) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="date_from">Дата перегляду від</label>
    <input id="date_from" name="date_from" type="date" value="<?= h($dateFrom) ?>">

    <label for="date_to">Дата перегляду до</label>
    <input id="date_to" name="date_to" type="date" value="<?= h($dateTo) ?>">

    <button type="submit">Застосувати</button>
    <a href="index.php">Скинути</a>
    <a href="index.php?<?= h($csvQuery) ?>">Експорт в CSV</a>
</form>

<h2>Топ контенту за переглядами</h2>
<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Назва</th>
            <th>Жанр</th>
            <th>Рік</th>
            <th>Перегляди</th>
            <th>Унікальні глядачі</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!$topContent): ?>
            <tr><td colspan="6">За обраними фільтрами даних не знайдено.</td></tr>
        <?php else: ?>
            <?php foreach ($topContent as $row): ?>
                <tr>
                    <td><?= h($row['id']) ?></td>
                    <td><?= h($row['title']) ?></td>
                    <td><?= h($row['genre']) ?></td>
                    <td><?= h($row['release_year']) ?></td>
                    <td><?= h($row['views_count']) ?></td>
                    <td><?= h($row['unique_viewers']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<h2>Підписки та дохід по тарифних планах</h2>
<table>
    <thead>
        <tr>
            <th>Тарифний план</th>
            <th>Ціна, грн</th>
            <th>Усього підписок</th>
            <th>Активних</th>
            <th>Сума активних, грн</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($plansStats as $p): ?>
            <tr>
                <td><?= h($p['title']) ?></td>
                <td><?= h($p['price']) ?></td>
                <td><?= h($p['total_subs']) ?></td>
                <td><?= h($p['active_subs']) ?></td>
                <td><?= h($p['active_sum']) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h2>Користувачі без активної підписки</h2>
<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Email</th>
            <th>Останній перегляд</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!$inactiveUsers): ?>
            <tr><td colspan="3">Всі користувачі мають активну підписку.</td></tr>
        <?php else: ?>
            <?php foreach ($inactiveUsers as $u): ?>
                <tr>
                    <td><?= h($u['id']) ?></td>
                    <td><?= h($u['email']) ?></td>
                    <td><?= h($u['last_watch'] ?? 'ще не дивився') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>