<?php
require __DIR__ . '/includes/bootstrap.php';

$me = require_login();
$errors = [];
$action = (string) input('action');

if (is_post() && $action === 'profile') {
    verify_csrf();
    $data = [
        'name'         => (string) input('name'),
        'username'     => strtolower((string) input('username')),
        'email'        => strtolower((string) input('email')),
        'phone'        => preg_replace('/[^\d+\s-]/', '', (string) input('phone')),
        'organization' => (string) input('organization'),
        'address'      => (string) input('address'),
    ];

    if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 80) {
        $errors['name'] = 'Please enter your full name.';
    }
    if (!preg_match('/^[a-z0-9_.]{3,30}$/', $data['username'])) {
        $errors['username'] = 'Use 3–30 letters, numbers, dots or underscores.';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if (mb_strlen($data['phone']) > 20) {
        $errors['phone'] = 'That phone number looks too long.';
    }
    if (mb_strlen($data['organization']) > 100) {
        $errors['organization'] = 'Keep it under 100 characters.';
    }
    if (mb_strlen($data['address']) > 200) {
        $errors['address'] = 'Keep it under 200 characters.';
    }
    if (!$errors) {
        $clash = fetch_one(
            'SELECT username, email FROM user_info WHERE (username = ? OR email = ?) AND id <> ? LIMIT 1',
            [$data['username'], $data['email'], $me['id']]
        );
        if ($clash) {
            $clash['username'] === $data['username']
                ? $errors['username'] = 'That username is already taken.'
                : $errors['email'] = 'Another account already uses that email.';
        }
    }

    $image = $me['image'];
    if (!$errors) {
        try {
            $image = store_upload('avatar', 'avatars') ?? $image;
        } catch (RuntimeException $e) {
            $errors['avatar'] = $e->getMessage();
        }
        if (input('remove_avatar')) {
            $image = null;
        }
    }

    if (!$errors) {
        query(
            'UPDATE user_info SET name = ?, username = ?, email = ?, phone = ?, organization = ?, address = ?, image = ? WHERE id = ?',
            [$data['name'], $data['username'], $data['email'], $data['phone'] ?: null, $data['organization'] ?: null, $data['address'] ?: null, $image, $me['id']]
        );
        flash('success', 'Your profile has been updated.');
        redirect('profile.php');
    }
}

if (is_post() && $action === 'password') {
    verify_csrf();
    $current = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['new_password_confirmation'] ?? '');

    if (!password_verify($current, $me['password'])) {
        $errors['current_password'] = 'Your current password is incorrect.';
    } elseif (strlen($new) < 8) {
        $errors['new_password'] = 'Use at least 8 characters.';
    } elseif ($new !== $confirm) {
        $errors['new_password_confirmation'] = "The passwords don't match.";
    }

    if (!$errors) {
        query('UPDATE user_info SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]);
        session_regenerate_id(true);
        flash('success', 'Your password has been changed.');
        redirect('settings.php');
    }
}

$val = fn(string $k) => $action === 'profile' ? old($k) : ($me[$k] ?? '');
$field = fn(string $n) => isset($errors[$n]) ? ' has-error' : '';
$err = fn(string $n) => isset($errors[$n]) ? '<p class="error-text">' . e($errors[$n]) . '</p>' : '';

$pageTitle = 'Settings';
require __DIR__ . '/includes/partials/header.php';
?>

<section class="page-hero">
    <div class="container-narrow">
        <a class="auth-back" style="margin-bottom:1.25rem" href="<?= url('profile.php') ?>"><?= icon('arrow-left') ?> Back to profile</a>
        <h1>Account settings</h1>
        <p>Update your personal details, profile photo and password.</p>
    </div>
</section>

<div class="container-narrow" style="margin-top: 2.5rem; display: grid; gap: 1.5rem">
    <form class="card" method="post" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="profile">
        <div class="card-header"><h2>Profile</h2><?= role_badge($me['roleName']) ?></div>
        <div class="card-body">
            <div style="display:flex; align-items:center; gap:1.25rem; margin-bottom:1.75rem; flex-wrap:wrap">
                <span data-avatar-preview class="avatar avatar-lg" style="display:contents"><?= avatar($me['name'], $me['image'], 'lg') ?></span>
                <div class="<?= $field('avatar') ?>" style="display:grid; gap:.4rem">
                    <label class="btn btn-sm" style="position:relative; overflow:hidden; width:fit-content">
                        <?= icon('upload') ?> Upload new photo
                        <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" data-avatar-input style="position:absolute; inset:0; opacity:0; cursor:pointer">
                    </label>
                    <?php if ($me['image']): ?>
                        <label class="checkbox" style="font-size:.85rem"><input type="checkbox" name="remove_avatar" value="1"> Remove current photo</label>
                    <?php endif; ?>
                    <?= $err('avatar') ?: '<p class="help">JPG, PNG, WebP or GIF, up to 5 MB.</p>' ?>
                </div>
            </div>

            <div class="field-row">
                <div class="field<?= $field('name') ?>">
                    <label class="label" for="name">Full name</label>
                    <input class="input" id="name" name="name" value="<?= e($val('name')) ?>" autocomplete="name" required>
                    <?= $err('name') ?>
                </div>
                <div class="field<?= $field('username') ?>">
                    <label class="label" for="username">Username</label>
                    <input class="input" id="username" name="username" value="<?= e($val('username')) ?>" autocomplete="username" required>
                    <?= $err('username') ?>
                </div>
            </div>
            <div class="field-row">
                <div class="field<?= $field('email') ?>">
                    <label class="label" for="email">Email</label>
                    <input class="input" id="email" name="email" type="email" value="<?= e($val('email')) ?>" autocomplete="email" required>
                    <?= $err('email') ?>
                </div>
                <div class="field<?= $field('phone') ?>">
                    <label class="label" for="phone">Phone <small>Optional</small></label>
                    <input class="input" id="phone" name="phone" type="tel" value="<?= e($val('phone')) ?>" autocomplete="tel">
                    <?= $err('phone') ?>
                </div>
            </div>
            <div class="field-row">
                <div class="field<?= $field('organization') ?>">
                    <label class="label" for="organization">Organization <small>Optional</small></label>
                    <input class="input" id="organization" name="organization" value="<?= e($val('organization')) ?>" autocomplete="organization">
                    <?= $err('organization') ?>
                </div>
                <div class="field<?= $field('address') ?>">
                    <label class="label" for="address">Location <small>Optional</small></label>
                    <input class="input" id="address" name="address" value="<?= e($val('address')) ?>" placeholder="City, Country" autocomplete="address-level2">
                    <?= $err('address') ?>
                </div>
            </div>
            <div style="display:flex; justify-content:flex-end; margin-top:1.75rem">
                <button class="btn btn-primary" type="submit"><?= icon('check') ?> Save profile</button>
            </div>
        </div>
    </form>

    <form class="card" method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <div class="card-header"><h2>Password</h2></div>
        <div class="card-body">
            <div class="field<?= $field('current_password') ?>">
                <label class="label" for="current_password">Current password</label>
                <input class="input" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                <?= $err('current_password') ?>
            </div>
            <div class="field-row">
                <div class="field<?= $field('new_password') ?>">
                    <label class="label" for="new_password">New password</label>
                    <input class="input" id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="8" required>
                    <?= $err('new_password') ?>
                </div>
                <div class="field<?= $field('new_password_confirmation') ?>">
                    <label class="label" for="new_password_confirmation">Confirm new password</label>
                    <input class="input" id="new_password_confirmation" name="new_password_confirmation" type="password" autocomplete="new-password" required>
                    <?= $err('new_password_confirmation') ?>
                </div>
            </div>
            <div style="display:flex; justify-content:flex-end; margin-top:1.75rem">
                <button class="btn btn-dark" type="submit"><?= icon('lock') ?> Update password</button>
            </div>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/partials/footer.php'; ?>
