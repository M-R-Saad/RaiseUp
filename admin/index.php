<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$periods = [
    'today' => ['Today', 'DATE(%s) = CURDATE()'],
    '7d'    => ['7 days', '%s >= NOW() - INTERVAL 7 DAY'],
    '30d'   => ['30 days', '%s >= NOW() - INTERVAL 30 DAY'],
    'all'   => ['All time', '1 = 1'],
];
$period = (string) input('period', '30d');
if (!isset($periods[$period])) {
    $period = '30d';
}
$cond = fn(string $col) => sprintf($periods[$period][1], $col);

$kpi = fetch_one(
    'SELECT (SELECT COALESCE(SUM(amount), 0) FROM donation WHERE ' . $cond('createdAt') . ') AS raised,
            (SELECT COUNT(*) FROM donation WHERE ' . $cond('createdAt') . ') AS donations,
            (SELECT COUNT(DISTINCT userID) FROM donation WHERE ' . $cond('createdAt') . ') AS donors,
            (SELECT COUNT(*) FROM campaign WHERE ' . $cond('createdAt') . ') AS campaigns,
            (SELECT COUNT(*) FROM user_info WHERE ' . $cond('createdAt') . ') AS users'
);
$average = $kpi['donations'] > 0 ? $kpi['raised'] / $kpi['donations'] : 0;

// Daily totals for the last 30 days (missing days filled with zero).
$daily = [];
foreach (fetch_all(
    'SELECT DATE(createdAt) AS day, SUM(amount) AS total, COUNT(*) AS n
       FROM donation WHERE createdAt >= CURDATE() - INTERVAL 29 DAY GROUP BY DATE(createdAt)'
) as $row) {
    $daily[$row['day']] = $row;
}
$series = [];
for ($i = 29; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $series[] = ['day' => $day, 'total' => (float) ($daily[$day]['total'] ?? 0), 'n' => (int) ($daily[$day]['n'] ?? 0)];
}
$max = max(1, ...array_column($series, 'total'));
$total30 = array_sum(array_column($series, 'total'));
$count30 = array_sum(array_column($series, 'n'));
$bestDay = array_reduce($series, fn($best, $d) => $d['total'] > ($best['total'] ?? -1) ? $d : $best, []);

$top = fetch_all(campaign_select() . " WHERE s.status IN ('Active', 'Completed') ORDER BY c.currentAmount DESC LIMIT 6");
$byCategory = fetch_all(
    'SELECT cat.categoryName, cat.icon, COALESCE(SUM(c.currentAmount), 0) AS raised, COUNT(c.campaignID) AS n
       FROM category cat LEFT JOIN campaign c ON c.categoryID = cat.categoryID
   GROUP BY cat.categoryID ORDER BY raised DESC'
);
$catMax = max(1, ...array_map(fn($r) => (float) $r['raised'], $byCategory));
$recent = fetch_all(
    'SELECT d.*, u.name, u.image, c.title, c.currency, c.campaignID
       FROM donation d JOIN user_info u ON u.id = d.userID JOIN campaign c ON c.campaignID = d.campaignID
   ORDER BY d.createdAt DESC LIMIT 8'
);

$pageTitle = 'Dashboard';
$pageSubtitle = 'Welcome back, ' . strtok(current_user()['name'], ' ') . '. Here is what is happening on RaiseUp.';
ob_start(); ?>
<nav class="segmented" aria-label="Period">
    <?php foreach ($periods as $key => [$label]): ?>
        <a href="<?= url('admin/index.php', ['period' => $key]) ?>" class="<?= $key === $period ? 'is-active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
<?php $topbarActions = ob_get_clean();
require __DIR__ . '/../includes/partials/admin-header.php';
?>

<section class="kpi-grid">
    <div class="kpi">
        <div class="kpi-top"><span>Amount raised</span><span class="kpi-icon"><?= icon('wallet') ?></span></div>
        <strong><?= money($kpi['raised']) ?></strong>
        <small><?= e($periods[$period][0]) ?> · from <?= number_format((int) $kpi['donors']) ?> donors</small>
    </div>
    <div class="kpi">
        <div class="kpi-top"><span>Donations</span><span class="kpi-icon pink"><?= icon('heart') ?></span></div>
        <strong><?= number_format((int) $kpi['donations']) ?></strong>
        <small><?= e($periods[$period][0]) ?></small>
    </div>
    <div class="kpi">
        <div class="kpi-top"><span>Average donation</span><span class="kpi-icon green"><?= icon('trending-up') ?></span></div>
        <strong><?= money(round($average, 2)) ?></strong>
        <small>Per transaction</small>
    </div>
    <div class="kpi">
        <div class="kpi-top"><span>Campaigns launched</span><span class="kpi-icon blue"><?= icon('megaphone') ?></span></div>
        <strong><?= number_format((int) $kpi['campaigns']) ?></strong>
        <small><?= number_format((int) $kpi['users']) ?> new users in this period</small>
    </div>
</section>

<section class="dash-grid">
    <div class="panel">
        <div class="panel-head"><h2>Donations · last 30 days</h2></div>
        <div class="panel-body">
            <div class="chart-summary">
                <div><strong><?= money($total30) ?></strong><span>Raised</span></div>
                <div><strong><?= number_format($count30) ?></strong><span>Donations</span></div>
                <?php if ($bestDay && $bestDay['total'] > 0): ?>
                    <div><strong><?= money($bestDay['total']) ?></strong><span>Best day (<?= e(format_date($bestDay['day'], 'M j')) ?>)</span></div>
                <?php endif; ?>
            </div>
            <div class="bar-chart" role="img" aria-label="Bar chart of daily donation totals over the last 30 days">
                <?php foreach ($series as $d): $h = round($d['total'] / $max * 100, 1); ?>
                    <div class="bar" style="--h: <?= $h ?>%">
                        <span></span>
                        <div class="tip"><?= e(format_date($d['day'], 'M j')) ?> · <?= money($d['total']) ?> (<?= $d['n'] ?>)</div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="bar-axis">
                <span><?= e(format_date($series[0]['day'], 'M j')) ?></span>
                <span><?= e(format_date($series[14]['day'], 'M j')) ?></span>
                <span>Today</span>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head"><h2>Top campaigns</h2><a href="<?= url('admin/campaigns.php', ['sort' => 'raised']) ?>">View all <?= icon('chevron-right') ?></a></div>
        <ol class="rank-list">
            <?php foreach ($top as $i => $c): $pct = percent($c['currentAmount'], $c['goalAmount']); ?>
                <li>
                    <span class="pos"><?= $i + 1 ?></span>
                    <div class="body">
                        <a href="<?= url('campaign.php', ['id' => $c['campaignID']]) ?>"><?= e($c['title']) ?></a>
                        <div class="progress"><span style="--value: <?= $pct ?>%"></span></div>
                    </div>
                    <div class="val"><strong><?= money($c['currentAmount'], $c['currency'], true) ?></strong><small><?= $pct ?>%</small></div>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<section class="dash-grid">
    <div class="panel">
        <div class="panel-head"><h2>Recent donations</h2><a href="<?= url('admin/donations.php') ?>">View all <?= icon('chevron-right') ?></a></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Donor</th><th>Campaign</th><th>Method</th><th class="num">Amount</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $d): ?>
                    <tr>
                        <td><div class="cell-user"><?= avatar($d['name'], $d['image'], 'sm') ?><div><strong><?= e($d['name']) ?></strong><small><?= e(time_ago($d['createdAt'])) ?><?= $d['isAnonymous'] ? ' · anonymous' : '' ?></small></div></div></td>
                        <td><a href="<?= url('campaign.php', ['id' => $d['campaignID']]) ?>" class="strong" style="color:var(--ink-900)"><?= e(excerpt($d['title'], 38)) ?></a></td>
                        <td class="nowrap"><?= $d['method'] === 'Card' ? 'Card' : 'Mobile wallet' ?></td>
                        <td class="num strong"><?= money($d['amount'], $d['currency']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head"><h2>Raised by category</h2></div>
        <ul class="rank-list">
            <?php foreach ($byCategory as $cat): ?>
                <li>
                    <span class="kpi-icon" style="width:32px;height:32px;border-radius:10px"><?= icon($cat['icon']) ?></span>
                    <div class="body">
                        <span class="name"><?= e($cat['categoryName']) ?></span>
                        <div class="progress"><span style="--value: <?= round($cat['raised'] / $catMax * 100) ?>%"></span></div>
                    </div>
                    <div class="val"><strong><?= money($cat['raised'], '$', true) ?></strong><small><?= (int) $cat['n'] ?> <?= (int) $cat['n'] === 1 ? 'campaign' : 'campaigns' ?></small></div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<?php require __DIR__ . '/../includes/partials/admin-footer.php'; ?>
