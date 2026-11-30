<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$q = mb_substr((string) input('q'), 0, 100);
$campaignFilter = (int) input('campaign');
$method = (string) input('method');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ?)';
    array_push($params, "%$q%", "%$q%");
}
if ($campaignFilter) {
    $where[] = 'd.campaignID = ?';
    $params[] = $campaignFilter;
}
if (in_array($method, ['Card', 'MFS'], true)) {
    $where[] = 'd.method = ?';
    $params[] = $method;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$from = ' FROM donation d JOIN user_info u ON u.id = d.userID JOIN campaign c ON c.campaignID = d.campaignID';

$summary = fetch_one('SELECT COUNT(*) AS n, COALESCE(SUM(d.amount), 0) AS total, COALESCE(MAX(d.amount), 0) AS biggest' . $from . $whereSql, $params);
$pg = paginate((int) $summary['n'], 20, (int) input('page', 1));
$rows = fetch_all(
    'SELECT d.*, u.name, u.email, u.image, c.title, c.currency, c.image AS campaignImage' . $from . $whereSql
    . " ORDER BY d.createdAt DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}",
    $params
);
$campaignOptions = fetch_all('SELECT campaignID, title FROM campaign ORDER BY title');

$pageTitle = 'Donations';
$pageSubtitle = 'Every contribution made on the platform.';
require __DIR__ . '/../includes/partials/admin-header.php';
?>

<section class="kpi-grid cols-3">
    <div class="kpi"><div class="kpi-top"><span>Total in view</span><span class="kpi-icon"><?= icon('wallet') ?></span></div><strong><?= money($summary['total']) ?></strong><small><?= $where ? 'Matching current filters' : 'All time' ?></small></div>
    <div class="kpi"><div class="kpi-top"><span>Donations</span><span class="kpi-icon pink"><?= icon('heart') ?></span></div><strong><?= number_format((int) $summary['n']) ?></strong><small>Transactions</small></div>
    <div class="kpi"><div class="kpi-top"><span>Largest gift</span><span class="kpi-icon green"><?= icon('trending-up') ?></span></div><strong><?= money($summary['biggest']) ?></strong><small>Single donation</small></div>
</section>

<div class="panel">
    <form class="filter-bar" method="get">
        <div class="input-group">
            <?= icon('search') ?>
            <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search donor name or email…" aria-label="Search">
        </div>
        <select class="select" name="campaign" aria-label="Campaign" onchange="this.form.submit()" style="max-width: 280px">
            <option value="">All campaigns</option>
            <?php foreach ($campaignOptions as $opt): ?>
                <option value="<?= (int) $opt['campaignID'] ?>" <?= $campaignFilter === (int) $opt['campaignID'] ? 'selected' : '' ?>><?= e(excerpt($opt['title'], 45)) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="select" name="method" aria-label="Method" onchange="this.form.submit()">
            <option value="">All methods</option>
            <option value="Card" <?= $method === 'Card' ? 'selected' : '' ?>>Card</option>
            <option value="MFS" <?= $method === 'MFS' ? 'selected' : '' ?>>Mobile wallet</option>
        </select>
        <button class="btn btn-sm btn-dark" type="submit">Filter</button>
    </form>

    <?php if ($rows): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Donor</th><th>Campaign</th><th>Message</th><th>Method</th><th>Date</th><th class="num">Amount</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $d): ?>
                    <tr>
                        <td><div class="cell-user"><?= avatar($d['name'], $d['image'], 'sm') ?><div><strong><?= e($d['name']) ?></strong><small><?= $d['isAnonymous'] ? 'Anonymous publicly' : e($d['email']) ?></small></div></div></td>
                        <td>
                            <div class="cell-campaign" style="min-width:220px">
                                <?php if (media_url($d['campaignImage'])): ?><img src="<?= e(media_url($d['campaignImage'])) ?>" alt="" loading="lazy"><?php else: ?><span class="thumb"></span><?php endif; ?>
                                <a href="<?= url('campaign.php', ['id' => $d['campaignID']]) ?>"><?= e($d['title']) ?></a>
                            </div>
                        </td>
                        <td style="max-width:240px"><?= $d['message'] ? '<span class="text-muted">“' . e(excerpt($d['message'], 60)) . '”</span>' : '<span class="text-muted">—</span>' ?></td>
                        <td class="nowrap"><?= $d['method'] === 'Card' ? 'Card' : 'Mobile wallet' ?></td>
                        <td class="nowrap"><?= e(format_date($d['createdAt'], 'M j, Y · g:i A')) ?></td>
                        <td class="num strong"><?= money($d['amount'], $d['currency']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="table-foot">
            <span>Showing <?= $pg['offset'] + 1 ?>–<?= $pg['offset'] + count($rows) ?> of <?= number_format((int) $summary['n']) ?></span>
            <?php require __DIR__ . '/../includes/partials/pagination.php'; ?>
        </div>
    <?php else: ?>
        <div class="table-empty">No donations match these filters.</div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/partials/admin-footer.php'; ?>
