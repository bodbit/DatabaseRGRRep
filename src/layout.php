<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';

function render_page(string $title, callable $content): void
{
    $pageTitle = $title;
    require __DIR__ . '/header.php';
    $content();
    require __DIR__ . '/footer.php';
}