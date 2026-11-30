<?php
require __DIR__ . '/includes/bootstrap.php';

$next = (string) input('next');
if (is_logged_in()) {
    redirect(safe_next($next, is_admin() ? 'admin/index.php' : 'index.php'));
}

$error = null;
if (is_post()) {
    verify_csrf();
    $login = (string) input('login');
    $password = (string) ($_POST['password'] ?? '');

    $user = fetch_one('SELECT * FROM user_info WHERE username = ? OR email = ? LIMIT 1', [$login, $login]);

    if ($user && password_verify($password, $user['password'])) {
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            query('UPDATE user_info SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        login_user($user);
        flash('success', 'Welcome back, ' . strtok($user['name'], ' ') . '!');
        $fallback = (int) $user['roleID'] === ROLE_ADMIN ? 'admin/index.php' : 'index.php';
        redirect(safe_next($next, $fallback));
    }
    $error = 'That email/username and password combination is incorrect.';
}

$pageTitle = 'Sign in';
$bodyClass = 'auth';
require __DIR__ . '/includes/partials/head.php';
require __DIR__ . '/includes/partials/flashes.php';
?>
<div class="auth-page">
    <?php
    $asideTitle = 'Welcome back to the community.';
    $asideText = 'Sign in to support the causes you love, follow campaigns and manage your own fundraisers.';
    require __DIR__ . '/includes/partials/auth-aside.php';
    ?>
    <main class="auth-main" id="main">
        <form class="auth-form" method="post" novalidate>
            <a class="auth-back" href="<?= url('index.php') ?>"><?= icon('arrow-left') ?> Back to home</a>
            <h1>Sign in</h1>
            <p class="text-muted">Good to see you again. Enter your details below.</p>

            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <?php if ($error): ?>
                <div class="alert alert-error" style="margin-bottom: 1.25rem"><?= icon('alert') ?> <span><?= e($error) ?></span></div>
            <?php endif; ?>

            <div class="field">
                <label class="label" for="login">Email or username</label>
                <div class="input-group">
                    <?= icon('mail') ?>
                    <input class="input" id="login" name="login" value="<?= e(old('login')) ?>" autocomplete="username" required autofocus>
                </div>
            </div>
            <div class="field">
                <label class="label" for="password">Password</label>
                <div class="input-group">
                    <?= icon('lock') ?>
                    <input class="input" id="password" name="password" type="password" autocomplete="current-password" required>
                </div>
            </div>

            <button class="btn btn-primary btn-lg btn-block" type="submit" style="margin-top: 1.75rem">Sign in <?= icon('arrow-right') ?></button>

            <div class="demo-hint">
                <strong>Trying the demo?</strong> Every demo account uses the password <code>password123</code>.
                <div class="demo-accounts">
                    <button type="button" data-demo-login="admin">Admin</button>
                    <button type="button" data-demo-login="maya">Fundraiser</button>
                    <button type="button" data-demo-login="alex">Donor</button>
                </div>
            </div>

            <p class="auth-switch">New to RaiseUp? <a href="<?= url('register.php', $next ? ['next' => $next] : []) ?>">Create an account</a></p>
        </form>
    </main>
</div>
</body>
</html>
