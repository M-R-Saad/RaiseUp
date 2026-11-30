<?php
/** @var string|null $pageTitle  @var string|null $pageDescription  @var string|null $bodyClass  @var array $extraCss */
$fullTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' · ' . config('app_name') : config('app_name') . ' · ' . config('tagline');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription ?? 'RaiseUp is a community crowdfunding platform that helps people fund the causes, ideas and creative projects they care about.') ?>">
    <meta name="theme-color" content="#6d28d9">
    <link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">
    <link rel="apple-touch-icon" href="<?= asset('img/apple-touch-icon.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <?php foreach ($extraCss ?? [] as $css): ?>
        <link rel="stylesheet" href="<?= asset($css) ?>">
    <?php endforeach; ?>
    <script>document.documentElement.classList.add('js');</script>
    <script src="<?= asset('js/app.js') ?>" defer></script>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
