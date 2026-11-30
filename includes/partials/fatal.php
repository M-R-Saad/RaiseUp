<?php
/** Minimal stand-alone error page (used when the database is unreachable). */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · RaiseUp</title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<main class="error-page">
    <div class="container-narrow">
        <img src="<?= asset('img/logo-mark.png') ?>" alt="" width="96" style="margin: 0 auto 1.5rem">
        <h1><?= e($title) ?></h1>
        <p class="text-muted" style="font-size: 1.1rem"><?= $message ?></p>
        <?php if (!empty($detail)): ?>
            <p><code><?= e($detail) ?></code></p>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
