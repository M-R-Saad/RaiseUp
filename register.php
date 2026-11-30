<?php
require __DIR__ . '/includes/bootstrap.php';

$next = (string) input('next');
if (is_logged_in()) {
    redirect(safe_next($next));
}

$errors = [];
if (is_post()) {
    verify_csrf();
    $name = (string) input('name');
    $username = strtolower((string) input('username'));
    $email = strtolower((string) input('email'));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirmation'] ?? '');
    $role = (int) input('role', ROLE_DONOR);

    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        $errors['name'] = 'Please enter your full name.';
    }
    if (!preg_match('/^[a-z0-9_.]{3,30}$/', $username)) {
        $errors['username'] = 'Use 3–30 letters, numbers, dots or underscores.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Use at least 8 characters.';
    } elseif ($password !== $confirm) {
        $errors['password_confirmation'] = "The passwords don't match.";
    }
    if (!in_array($role, [ROLE_DONOR, ROLE_FUNDRAISER], true)) {
        $errors['role'] = 'Choose how you want to use RaiseUp.';
    }

    if (!$errors) {
        $taken = fetch_one('SELECT username, email FROM user_info WHERE username = ? OR email = ? LIMIT 1', [$username, $email]);
        if ($taken) {
            $taken['username'] === $username
                ? $errors['username'] = 'That username is already taken.'
                : $errors['email'] = 'An account with that email already exists.';
        }
    }

    if (!$errors) {
        query(
            'INSERT INTO user_info (name, username, email, password, roleID) VALUES (?, ?, ?, ?, ?)',
            [$name, $username, $email, password_hash($password, PASSWORD_DEFAULT), $role]
        );
        login_user(['id' => (int) db()->lastInsertId()]);
        flash('success', 'Welcome to RaiseUp, ' . strtok($name, ' ') . '! Your account is ready.');
        redirect(safe_next($next, $role === ROLE_FUNDRAISER ? 'create-campaign.php' : 'campaigns.php'));
    }
}

$field = fn(string $n) => isset($errors[$n]) ? ' has-error' : '';
$err = fn(string $n) => isset($errors[$n]) ? '<p class="error-text">' . e($errors[$n]) . '</p>' : '';
$role = (int) old('role', (string) ROLE_DONOR);

$pageTitle = 'Create an account';
$bodyClass = 'auth';
require __DIR__ . '/includes/partials/head.php';
require __DIR__ . '/includes/partials/flashes.php';
?>
<div class="auth-page">
    <?php
    $asideTitle = 'Every big change starts with a small step.';
    $asideText = "Don't have an account yet? No problem. Sign up and start contributing to the causes you care about today.";
    require __DIR__ . '/includes/partials/auth-aside.php';
    ?>
    <main class="auth-main" id="main">
        <form class="auth-form" method="post" novalidate>
            <a class="auth-back" href="<?= url('index.php') ?>"><?= icon('arrow-left') ?> Back to home</a>
            <h1>Create your account</h1>
            <p class="text-muted">It's free and takes less than a minute.</p>

            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <div class="field<?= $field('role') ?>">
                <span class="label">I want to…</span>
                <div class="choice-grid">
                    <label class="choice">
                        <input type="radio" name="role" value="<?= ROLE_DONOR ?>" <?= $role === ROLE_DONOR ? 'checked' : '' ?>>
                        <span class="choice-body"><?= icon('heart') ?><span><strong>Donate</strong><small>Support campaigns</small></span></span>
                    </label>
                    <label class="choice">
                        <input type="radio" name="role" value="<?= ROLE_FUNDRAISER ?>" <?= $role === ROLE_FUNDRAISER ? 'checked' : '' ?>>
                        <span class="choice-body"><?= icon('flag') ?><span><strong>Fundraise</strong><small>Start campaigns</small></span></span>
                    </label>
                </div>
                <?= $err('role') ?>
            </div>

            <div class="field<?= $field('name') ?>">
                <label class="label" for="name">Full name</label>
                <input class="input" id="name" name="name" value="<?= e(old('name')) ?>" autocomplete="name" required>
                <?= $err('name') ?>
            </div>
            <div class="field-row">
                <div class="field<?= $field('username') ?>">
                    <label class="label" for="username">Username</label>
                    <input class="input" id="username" name="username" value="<?= e(old('username')) ?>" autocomplete="username" required>
                    <?= $err('username') ?>
                </div>
                <div class="field<?= $field('email') ?>">
                    <label class="label" for="email">Email</label>
                    <input class="input" id="email" name="email" type="email" value="<?= e(old('email')) ?>" autocomplete="email" required>
                    <?= $err('email') ?>
                </div>
            </div>
            <div class="field-row">
                <div class="field<?= $field('password') ?>">
                    <label class="label" for="password">Password</label>
                    <input class="input" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                    <?= $err('password') ?: '<p class="help">At least 8 characters.</p>' ?>
                </div>
                <div class="field<?= $field('password_confirmation') ?>">
                    <label class="label" for="password_confirmation">Confirm password</label>
                    <input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                    <?= $err('password_confirmation') ?>
                </div>
            </div>

            <button class="btn btn-primary btn-lg btn-block" type="submit" style="margin-top: 1.75rem">Create account <?= icon('arrow-right') ?></button>
            <p class="auth-switch">Already have an account? <a href="<?= url('login.php', $next ? ['next' => $next] : []) ?>">Sign in</a></p>
        </form>
    </main>
</div>
</body>
</html>
