<?php
/**
 * Site header + opening <main>. Pair with partials/footer.php.
 */
require __DIR__ . '/head.php';
$me = current_user();
$q = is_page('campaigns.php') ? (string) input('q') : '';

$navLinks = [
    ['campaigns.php', 'Discover', 'search', is_page('campaigns.php', 'campaign.php', 'donate.php')],
    ['index.php#how-it-works', 'How it works', 'sparkles', false],
    ['create-campaign.php', 'Start a campaign', 'flag', is_page('create-campaign.php')],
];
?>
<a class="sr-only" href="#main">Skip to content</a>

<header class="site-header" data-header>
    <div class="container nav">
        <a class="brand" href="<?= url('index.php') ?>" aria-label="RaiseUp home">
            <img src="<?= asset('img/logo-mark.png') ?>" alt="" width="40" height="30">
            <span>Raise<b>Up</b></span>
        </a>

        <nav class="nav-links" aria-label="Main">
            <?php foreach ($navLinks as [$href, $label, , $active]): ?>
                <a class="nav-link <?= $active ? 'is-active' : '' ?>" href="<?= url($href) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="nav-actions">
            <form class="nav-search" action="<?= url('campaigns.php') ?>" method="get" role="search">
                <?= icon('search') ?>
                <label class="sr-only" for="nav-q">Search campaigns</label>
                <input id="nav-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Search campaigns">
            </form>

            <?php if ($me): ?>
                <details class="user-menu">
                    <summary>
                        <?= avatar($me['name'], $me['image'], 'sm') ?>
                        <span><?= e(strtok($me['name'], ' ')) ?></span>
                        <?= icon('chevron-down') ?>
                    </summary>
                    <div class="menu-panel">
                        <div class="menu-head">
                            <strong><?= e($me['name']) ?></strong>
                            <small><?= e($me['email']) ?></small>
                        </div>
                        <?php if (is_admin()): ?>
                            <a href="<?= url('admin/index.php') ?>"><?= icon('grid') ?> Admin console</a>
                        <?php endif; ?>
                        <a href="<?= url('profile.php') ?>"><?= icon('user') ?> My profile</a>
                        <a href="<?= url('create-campaign.php') ?>"><?= icon('plus') ?> New campaign</a>
                        <a href="<?= url('settings.php') ?>"><?= icon('settings') ?> Settings</a>
                        <hr>
                        <form action="<?= url('logout.php') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit"><?= icon('log-out') ?> Sign out</button>
                        </form>
                    </div>
                </details>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="<?= url('login.php') ?>">Sign in</a>
                <a class="btn btn-dark btn-sm" href="<?= url('register.php') ?>">Get started</a>
            <?php endif; ?>

            <button class="btn btn-ghost btn-icon nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="mobile-menu" aria-label="Open menu">
                <?= icon('menu') ?>
            </button>
        </div>
    </div>
</header>

<div class="mobile-menu" id="mobile-menu" data-mobile-menu>
    <form class="nav-search" action="<?= url('campaigns.php') ?>" method="get" role="search">
        <?= icon('search') ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search campaigns" aria-label="Search campaigns">
    </form>
    <?php foreach ($navLinks as [$href, $label, $ico]): ?>
        <a class="mobile-link" href="<?= url($href) ?>"><?= icon($ico) ?> <?= e($label) ?></a>
    <?php endforeach; ?>
    <?php if ($me): ?>
        <?php if (is_admin()): ?>
            <a class="mobile-link" href="<?= url('admin/index.php') ?>"><?= icon('grid') ?> Admin console</a>
        <?php endif; ?>
        <a class="mobile-link" href="<?= url('profile.php') ?>"><?= icon('user') ?> My profile</a>
        <a class="mobile-link" href="<?= url('settings.php') ?>"><?= icon('settings') ?> Settings</a>
        <form class="mobile-actions" action="<?= url('logout.php') ?>" method="post">
            <?= csrf_field() ?>
            <button class="btn btn-block" type="submit"><?= icon('log-out') ?> Sign out</button>
        </form>
    <?php else: ?>
        <div class="mobile-actions">
            <a class="btn btn-primary btn-block" href="<?= url('register.php') ?>">Create a free account</a>
            <a class="btn btn-block" href="<?= url('login.php') ?>">Sign in</a>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/flashes.php'; ?>

<main id="main">
