<?php /** Brand panel shown beside the sign-in / sign-up forms. @var string $asideTitle @var string $asideText */ ?>
<aside class="auth-aside">
    <a class="brand" href="<?= url('index.php') ?>">
        <img src="<?= asset('img/logo-mark.png') ?>" alt="" width="40" height="30">
        <span>Raise<b>Up</b></span>
    </a>
    <img class="bird" src="<?= asset('img/logo-mark.png') ?>" alt="">
    <div>
        <h2><?= e($asideTitle) ?></h2>
        <p><?= e($asideText) ?></p>
    </div>
</aside>
