<?php
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();

// Change a user's role.
if (is_post()) {
    verify_csrf();
    $userId = (int) input('user_id');
    $roleId = (int) input('role');
    $target = fetch_one('SELECT id, name FROM user_info WHERE id = ?', [$userId]);
    $roleName = fetch_value('SELECT roleName FROM roles WHERE roleID = ?', [$roleId]);

    if (!$target || !$roleName) {
        flash('error', 'That change could not be applied.');
    } elseif ((int) $target['id'] === (int) $admin['id']) {
        flash('error', "You can't change your own role.");
    } else {
        query('UPDATE user_info SET roleID = ? WHERE id = ?', [$roleId, $userId]);
        flash('success', $target['name'] . ' is now a ' . strtolower($roleName) . '.');
    }
    redirect(safe_next((string) input('return'), 'admin/users.php'));
}

$q = mb_substr((string) input('q'), 0, 100);
$roleFilter = (int) input('role');
$roles = fetch_all('SELECT roleID, roleName FROM roles ORDER BY roleID');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
if ($roleFilter) {
    $where[] = 'u.roleID = ?';
    $params[] = $roleFilter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$total = (int) fetch_value('SELECT COUNT(*) FROM user_info u' . $whereSql, $params);
$pg = paginate($total, 15, (int) input('page', 1));
$users = fetch_all(
    "SELECT u.*, r.roleName,
            (SELECT COUNT(*) FROM campaign c WHERE c.userID = u.id) AS campaigns,
            (SELECT COUNT(*) FROM donation d WHERE d.userID = u.id) AS donations,
            (SELECT COALESCE(SUM(amount), 0) FROM donation d WHERE d.userID = u.id) AS given
       FROM user_info u JOIN roles r ON r.roleID = u.roleID
       $whereSql
   ORDER BY u.createdAt DESC
      LIMIT {$pg['limit']} OFFSET {$pg['offset']}",
    $params
);

$pageTitle = 'Users';
$pageSubtitle = 'Everyone with a RaiseUp account, and what they have been up to.';
require __DIR__ . '/../includes/partials/admin-header.php';
?>

<div class="panel">
    <form class="filter-bar" method="get">
        <div class="input-group">
            <?= icon('search') ?>
            <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, username or email…" aria-label="Search">
        </div>
        <select class="select" name="role" aria-label="Role" onchange="this.form.submit()">
            <option value="">All roles</option>
            <?php foreach ($roles as $r): ?>
                <option value="<?= (int) $r['roleID'] ?>" <?= $roleFilter === (int) $r['roleID'] ? 'selected' : '' ?>><?= e($r['roleName']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-dark" type="submit">Filter</button>
    </form>

    <?php if ($users): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>User</th><th>Organization</th><th class="num">Campaigns</th><th class="num">Donations</th><th class="num">Given</th><th>Joined</th><th>Role</th></tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <div class="cell-user">
                                <?= avatar($u['name'], $u['image'], 'sm') ?>
                                <div><strong><a href="<?= url('profile.php', ['u' => $u['username']]) ?>" style="color:inherit"><?= e($u['name']) ?></a></strong><small><?= e($u['email']) ?></small></div>
                            </div>
                        </td>
                        <td><?= $u['organization'] ? e($u['organization']) : '<span class="text-muted">—</span>' ?></td>
                        <td class="num"><?= (int) $u['campaigns'] ?></td>
                        <td class="num"><?= (int) $u['donations'] ?></td>
                        <td class="num strong"><?= money($u['given']) ?></td>
                        <td class="nowrap"><?= e(format_date($u['createdAt'])) ?></td>
                        <td>
                            <?php if ((int) $u['id'] === (int) $admin['id']): ?>
                                <?= role_badge($u['roleName']) ?> <small class="text-muted">(you)</small>
                            <?php else: ?>
                                <form class="inline-form" method="post" data-confirm="Change this user's role?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <input type="hidden" name="return" value="<?= e(current_url()) ?>">
                                    <select class="select" name="role" data-autosubmit data-current="<?= (int) $u['roleID'] ?>" aria-label="Role">
                                        <?php foreach ($roles as $r): ?>
                                            <option value="<?= (int) $r['roleID'] ?>" <?= (int) $u['roleID'] === (int) $r['roleID'] ? 'selected' : '' ?>><?= e($r['roleName']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <noscript><button class="btn btn-xs" type="submit">Save</button></noscript>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="table-foot">
            <span>Showing <?= $pg['offset'] + 1 ?>–<?= $pg['offset'] + count($users) ?> of <?= number_format($total) ?></span>
            <?php require __DIR__ . '/../includes/partials/pagination.php'; ?>
        </div>
    <?php else: ?>
        <div class="table-empty">No users match these filters.</div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/partials/admin-footer.php'; ?>
