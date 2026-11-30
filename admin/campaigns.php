<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

// Change a campaign's status (also used by the admin controls on campaign.php).
if (is_post()) {
    verify_csrf();
    $id = (int) input('campaign_id');
    $statusId = (int) input('status');
    $status = fetch_value('SELECT status FROM status WHERE statusID = ?', [$statusId]);
    $title = fetch_value('SELECT title FROM campaign WHERE campaignID = ?', [$id]);
    if ($status && $title) {
        query('UPDATE campaign SET statusID = ? WHERE campaignID = ?', [$statusId, $id]);
        flash('success', '“' . $title . '” is now ' . strtolower($status) . '.');
    } else {
        flash('error', 'That change could not be applied.');
    }
    redirect(safe_next((string) input('return'), 'admin/campaigns.php'));
}

$q = mb_substr((string) input('q'), 0, 100);
$statusFilter = (int) input('status');
$categoryFilter = (int) input('category');
$sort = (string) input('sort', 'newest');
$sorts = [
    'newest'   => ['Newest first', 'c.createdAt DESC'],
    'oldest'   => ['Oldest first', 'c.createdAt ASC'],
    'raised'   => ['Most raised', 'c.currentAmount DESC'],
    'progress' => ['Highest progress', '(c.currentAmount / c.goalAmount) DESC'],
];
if (!isset($sorts[$sort])) {
    $sort = 'newest';
}

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(c.title LIKE ? OR u.name LIKE ?)';
    array_push($params, "%$q%", "%$q%");
}
if ($statusFilter) {
    $where[] = 'c.statusID = ?';
    $params[] = $statusFilter;
}
if ($categoryFilter) {
    $where[] = 'c.categoryID = ?';
    $params[] = $categoryFilter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$total = (int) fetch_value('SELECT COUNT(*) FROM campaign c JOIN user_info u ON u.id = c.userID' . $whereSql, $params);
$pg = paginate($total, 12, (int) input('page', 1));
$rows = fetch_all(
    campaign_select() . $whereSql . ' ORDER BY ' . $sorts[$sort][1] . " LIMIT {$pg['limit']} OFFSET {$pg['offset']}",
    $params
);

$pageTitle = 'Campaigns';
$pageSubtitle = 'Review, suspend or reactivate fundraising campaigns.';
$topbarActions = '<a class="btn btn-sm btn-primary hide-sm" href="' . url('create-campaign.php') . '">' . icon('plus') . ' New campaign</a>';
require __DIR__ . '/../includes/partials/admin-header.php';
?>

<div class="panel">
    <form class="filter-bar" method="get">
        <div class="input-group">
            <?= icon('search') ?>
            <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search title or organizer…" aria-label="Search">
        </div>
        <select class="select" name="status" aria-label="Status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            <?php foreach (statuses() as $s): ?>
                <option value="<?= (int) $s['statusID'] ?>" <?= $statusFilter === (int) $s['statusID'] ? 'selected' : '' ?>><?= e($s['status']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="select" name="category" aria-label="Category" onchange="this.form.submit()">
            <option value="">All categories</option>
            <?php foreach (categories() as $cat): ?>
                <option value="<?= (int) $cat['categoryID'] ?>" <?= $categoryFilter === (int) $cat['categoryID'] ? 'selected' : '' ?>><?= e($cat['categoryName']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="select" name="sort" aria-label="Sort" onchange="this.form.submit()">
            <?php foreach ($sorts as $key => [$label]): ?>
                <option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-dark" type="submit">Filter</button>
    </form>

    <?php if ($rows): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Campaign</th><th>Organizer</th><th>Progress</th><th class="num">Raised</th><th>Created</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $c): $pct = percent($c['currentAmount'], $c['goalAmount']); ?>
                    <tr>
                        <td>
                            <div class="cell-campaign">
                                <?php if (media_url($c['image'])): ?><img src="<?= e(media_url($c['image'])) ?>" alt="" loading="lazy"><?php else: ?><span class="thumb"></span><?php endif; ?>
                                <div><a href="<?= url('campaign.php', ['id' => $c['campaignID']]) ?>"><?= e($c['title']) ?></a><small><?= e($c['categoryName']) ?> · #<?= (int) $c['campaignID'] ?></small></div>
                            </div>
                        </td>
                        <td><div class="cell-user"><?= avatar($c['ownerName'], $c['ownerImage'], 'sm') ?><div><strong><?= e($c['ownerName']) ?></strong><small>@<?= e($c['ownerUsername']) ?></small></div></div></td>
                        <td class="cell-progress"><div class="progress"><span style="--value: <?= $pct ?>%"></span></div><small><?= $pct ?>% of <?= money($c['goalAmount'], $c['currency'], true) ?></small></td>
                        <td class="num strong"><?= money($c['currentAmount'], $c['currency']) ?></td>
                        <td class="nowrap"><?= e(format_date($c['createdAt'])) ?></td>
                        <td>
                            <form class="inline-form" method="post" data-confirm="Change the status of this campaign?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="campaign_id" value="<?= (int) $c['campaignID'] ?>">
                                <input type="hidden" name="return" value="<?= e(current_url()) ?>">
                                <select class="select" name="status" data-autosubmit data-current="<?= (int) $c['statusID'] ?>" aria-label="Status">
                                    <?php foreach (statuses() as $s): ?>
                                        <option value="<?= (int) $s['statusID'] ?>" <?= (int) $c['statusID'] === (int) $s['statusID'] ? 'selected' : '' ?>><?= e($s['status']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <noscript><button class="btn btn-xs" type="submit">Save</button></noscript>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="table-foot">
            <span>Showing <?= $pg['offset'] + 1 ?>–<?= $pg['offset'] + count($rows) ?> of <?= number_format($total) ?></span>
            <?php require __DIR__ . '/../includes/partials/pagination.php'; ?>
        </div>
    <?php else: ?>
        <div class="table-empty">No campaigns match these filters.</div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/partials/admin-footer.php'; ?>
