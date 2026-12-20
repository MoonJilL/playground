<?php

declare(strict_types=1);

$title = $pageTitle ?? 'Admin — ' . app_config('name');
$extraStyles = isset($pageStyles) && is_array($pageStyles) ? $pageStyles : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?></title>

    <link rel="icon" href="<?= e(url('/public/favicon.ico')) ?>" sizes="any">
    <link rel="icon" href="<?= e(url('/public/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
    <?php foreach ($extraStyles as $stylePath): ?>
        <link rel="stylesheet" href="<?= e(asset((string) $stylePath)) ?>">
    <?php endforeach; ?>
</head>
<body class="admin-auth-body">
    <main class="admin-auth-main">
        <?= $content ?? '' ?>
    </main>
</body>
</html>
