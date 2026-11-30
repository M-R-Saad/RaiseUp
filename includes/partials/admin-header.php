<?php
/**
 * Admin shell (sidebar + top bar). Pair with partials/admin-footer.php.
 * @var string $pageTitle  @var string|null $pageSubtitle  @var string|null $topbarActions
 */
$extraCss = ['css/admin.css'];
$bodyClass = 'admin';
require __DIR__ . '/head.php';
$me = current_user();
$counts = fetch_one(
    "SELECT (SELECT COUNT(*) FROM campaign) AS campaigns,
            (SELECT COUNT(*) FROM user_info) AS users,
            (SELECT COUNT(*) FROM donation) AS donations"
);
$nav = [
    ['admin/index.php', 'Dashboard', 'grid', null],
    ['admin/campaigns.php', 'Campaigns', 'megaphone', $counts['campaigns']],
    ['admin/users.php', 'Users', 'users', $counts['users']],
    ['admin/donations.php', 'Donations', 'wallet', $counts['donations']],
];
?>
<div class="admin-shell">
    <aside class="admin-sidebar" data-admin-sidebar>
        <a class="brand" href="<?= url('admin/index.php') ?>">
            <img src="<?= asset('img/logo-mark.png') ?>" alt="" width="36" height="27">
            <span>Raise<b>Up</b></span><small>Admin</small>
        </a>
        <nav class="admin-nav" aria-label="Admin">
            <span class="admin-nav-label">Manage</span>
            <?php foreach ($nav as [$href, $label, $ico, $count]): ?>
                <a href="<?= url($href) ?>" class="<?= is_page($href) ? 'is-active' : '' ?>">
                    <?= icon($ico) ?> <?= e($label) ?>
                    <?php if ($count !== null): ?><span class="count"><?= number_format((int) $count) ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="admin-sidebar-foot admin-nav">
            <a href="<?= url('index.php') ?>"><?= icon('home') ?> View website</a>
            <form action="<?= url('logout.php') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="admin-nav-btn"><?= icon('log-out') ?> Sign out</button>
            </form>
            <div class="admin-me">
                <?= avatar($me['name'], $me['image'], 'sm') ?>
                <div><strong><?= e($me['name']) ?></strong><small><?= e($me['email']) ?></small></div>
            </div>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-icon admin-toggle" type="button" data-admin-toggle aria-label="Open navigation"><?= icon('menu') ?></button>
            <div>
                <h1><?= e($pageTitle) ?></h1>
                <?php if (!empty($pageSubtitle)): ?><p><?= e($pageSubtitle) ?></p><?php endif; ?>
            </div>
            <div class="actions"><?= $topbarActions ?? '' ?></div>
        </header>
        <?php require __DIR__ . '/flashes.php'; ?>
        <main class="admin-content" id="main">
