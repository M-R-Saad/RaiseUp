<?php
require __DIR__ . '/includes/bootstrap.php';

$q        = mb_substr((string) input('q'), 0, 100);
$category = (string) input('category');
$sort     = (string) input('sort', 'newest');
$page     = max(1, (int) input('page', 1));

$sorts = [
    'newest'   => ['Newest', 'c.createdAt DESC'],
    'trending' => ['Trending', 'recent DESC, c.createdAt DESC'],
    'funded'   => ['Most funded', 'c.currentAmount DESC'],
    'closest'  => ['Closest to goal', '(c.currentAmount / c.goalAmount) DESC'],
];
if (!isset($sorts[$sort])) {
    $sort = 'newest';
}

$where = ["s.status IN ('Active', 'Completed')"];
$params = [];
if ($q !== '') {
    $where[] = '(c.title LIKE ? OR c.description LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}
$activeCategory = null;
foreach (categories() as $cat) {
    if ($cat['slug'] === $category) {
        $activeCategory = $cat;
        $where[] = 'c.categoryID = ?';
        $params[] = $cat['categoryID'];
    }
}
$whereSql = ' WHERE ' . implode(' AND ', $where);

$total = (int) fetch_value(
    'SELECT COUNT(*) FROM campaign c JOIN status s ON s.statusID = c.statusID' . $whereSql,
    $params
);
$pg = paginate($total, 9, $page);

$recent = '(SELECT COUNT(*) FROM donation d2 WHERE d2.campaignID = c.campaignID AND d2.createdAt >= NOW() - INTERVAL 14 DAY) AS recent';
$campaigns = fetch_all(
    campaign_select($recent)
    . $whereSql
    . ' ORDER BY ' . $sorts[$sort][1]
    . ' LIMIT ' . $pg['limit'] . ' OFFSET ' . $pg['offset'],
    $params
);

$pageTitle = $activeCategory ? $activeCategory['categoryName'] . ' campaigns' : 'Discover campaigns';
require __DIR__ . '/includes/partials/header.php';
?>

<section class="page-hero">
    <div class="container">
        <span class="eyebrow">Discover</span>
        <h1><?= $activeCategory ? e($activeCategory['categoryName']) : 'Find a cause to champion' ?></h1>
        <p>Browse campaigns from creators, nonprofits and neighbours. Every contribution, big or small, moves an idea closer to reality.</p>

        <form class="toolbar" method="get" action="<?= url('campaigns.php') ?>" role="search">
            <?php if ($activeCategory): ?>
                <input type="hidden" name="category" value="<?= e($activeCategory['slug']) ?>">
            <?php endif; ?>
            <div class="search input-group">
                <?= icon('search') ?>
                <label class="sr-only" for="q">Search</label>
                <input class="input" id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Search by title or keyword…">
            </div>
            <label class="sr-only" for="sort">Sort by</label>
            <select class="select" id="sort" name="sort" onchange="this.form.submit()">
                <?php foreach ($sorts as $key => [$label]): ?>
                    <option value="<?= $key ?>" <?= $key === $sort ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-dark" type="submit" style="height:52px">Search</button>
        </form>

        <nav class="chip-row" aria-label="Categories">
            <a class="chip <?= !$activeCategory ? 'is-active' : '' ?>" href="<?= url('campaigns.php', array_filter(['q' => $q, 'sort' => $sort !== 'newest' ? $sort : null])) ?>">All</a>
            <?php foreach (categories() as $cat): ?>
                <a class="chip <?= $activeCategory && $activeCategory['slug'] === $cat['slug'] ? 'is-active' : '' ?>"
                   href="<?= url('campaigns.php', array_filter(['category' => $cat['slug'], 'q' => $q, 'sort' => $sort !== 'newest' ? $sort : null])) ?>">
                    <?= icon($cat['icon']) ?> <?= e($cat['categoryName']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</section>

<section class="container">
    <div class="results-meta">
        <span>
            <strong><?= number_format($total) ?></strong> <?= $total === 1 ? 'campaign' : 'campaigns' ?>
            <?php if ($q !== ''): ?> matching “<?= e($q) ?>”<?php endif; ?>
        </span>
        <?php if ($q !== '' || $activeCategory): ?>
            <a href="<?= url('campaigns.php') ?>" class="btn btn-ghost btn-sm"><?= icon('x') ?> Clear filters</a>
        <?php endif; ?>
    </div>

    <?php if ($campaigns): ?>
        <div class="campaign-grid">
            <?php foreach ($campaigns as $c): ?>
                <?php require __DIR__ . '/includes/partials/campaign-card.php'; ?>
            <?php endforeach; ?>
        </div>

        <?php require __DIR__ . '/includes/partials/pagination.php'; ?>
    <?php else: ?>
        <div class="empty-state">
            <span class="empty-icon"><?= icon('search') ?></span>
            <h3>No campaigns found</h3>
            <p>We couldn't find anything matching your search. Try a different keyword or browse all categories.</p>
            <a class="btn btn-primary" href="<?= url('campaigns.php') ?>">Browse all campaigns</a>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/partials/footer.php'; ?>
