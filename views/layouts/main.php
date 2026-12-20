<?php

declare(strict_types=1);

use App\Helpers\PlayerIdentity;

$title = $pageTitle ?? app_config('name');
$description = $metaDescription ?? app_config('tagline');
$extraStyles = isset($pageStyles) && is_array($pageStyles) ? $pageStyles : [];
$extraScripts = isset($pageScripts) && is_array($pageScripts) ? $pageScripts : [];
$loadGsap = !empty($useGsap);
$loadPhaser = !empty($usePhaser);
$activePlayer = PlayerIdentity::current();

$allowedThemes = ['fire', 'water', 'earth', 'air', 'light'];
$requestedTheme = isset($elementTheme) ? strtolower(trim((string) $elementTheme)) : 'fire';
$themeSlug = in_array($requestedTheme, $allowedThemes, true) ? $requestedTheme : 'fire';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($description) ?>">
    <?php if (isset($pageRobots) && is_string($pageRobots) && $pageRobots !== ''): ?>
        <meta name="robots" content="<?= e($pageRobots) ?>">
    <?php endif; ?>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title) ?></title>

    <link rel="icon" href="<?= e(url('/public/favicon.ico')) ?>" sizes="any">
    <link rel="icon" href="<?= e(url('/public/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/layout.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/pixel.css')) ?>">
    <?php foreach ($extraStyles as $stylePath): ?>
        <link rel="stylesheet" href="<?= e(asset((string) $stylePath)) ?>">
    <?php endforeach; ?>
</head>
<body
    class="pg-public theme-<?= e($themeSlug) ?>"
    data-element="<?= e($themeSlug) ?>"
    data-base-url="<?= e(base_path()) ?>"
    data-current-player-id="<?= $activePlayer !== null ? e((string) $activePlayer['id']) : '' ?>"
    data-current-player-nickname="<?= $activePlayer !== null ? e((string) $activePlayer['nickname']) : '' ?>"
>
    <a href="#main-content" class="skip-link">Skip to main content</a>
    <?php partial('components/navbar'); ?>

    <main id="main-content" class="site-main">
        <?= $content ?? '' ?>
    </main>

    <?php partial('components/footer', ['elementTheme' => $themeSlug]); ?>
    <?php partial('components/nickname-modal'); ?>

    <?php if ($loadGsap): ?>
        <script src="<?= e(asset('vendor/gsap/gsap.min.js')) ?>" defer></script>
        <script src="<?= e(asset('vendor/gsap/ScrollTrigger.min.js')) ?>" defer></script>
    <?php endif; ?>
    <?php if ($loadPhaser): ?>
        <script src="<?= e(asset('vendor/phaser/phaser.min.js')) ?>" defer></script>
    <?php endif; ?>
    <script type="module" src="<?= e(asset('js/core/app.js')) ?>"></script>
    <?php foreach ($extraScripts as $scriptPath): ?>
        <script type="module" src="<?= e(asset((string) $scriptPath)) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
