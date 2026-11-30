<?php
require __DIR__ . '/includes/bootstrap.php';

$id = (int) input('id');
$campaign = $id ? find_campaign($id) : null;
$me = current_user();
$isOwner = $campaign && $me && (int) $campaign['userID'] === (int) $me['id'];

// Suspended / cancelled campaigns are only visible to their owner and admins.
$visible = $campaign && (in_array($campaign['status'], ['Active', 'Completed'], true) || $isOwner || is_admin());

if (!$visible) {
    http_response_code(404);
    $pageTitle = 'Campaign not found';
    require __DIR__ . '/includes/partials/header.php'; ?>
    <section class="error-page">
        <div>
            <div class="code text-gradient">404</div>
            <h1>We couldn't find that campaign</h1>
            <p class="text-muted">It may have been removed, or the link might be wrong.</p>
            <a class="btn btn-primary" href="<?= url('campaigns.php') ?>">Discover campaigns</a>
        </div>
    </section>
    <?php require __DIR__ . '/includes/partials/footer.php';
    exit;
}

$pct = percent($campaign['currentAmount'], $campaign['goalAmount']);
$cur = $campaign['currency'];
$supporters = fetch_all(
    'SELECT d.amount, d.message, d.isAnonymous, d.createdAt, u.name, u.image
       FROM donation d JOIN user_info u ON u.id = d.userID
      WHERE d.campaignID = ? ORDER BY d.createdAt DESC LIMIT 8',
    [$id]
);
$topDonation = fetch_one(
    'SELECT d.amount, d.isAnonymous, u.name FROM donation d JOIN user_info u ON u.id = d.userID
      WHERE d.campaignID = ? ORDER BY d.amount DESC, d.createdAt ASC LIMIT 1',
    [$id]
);
$ownerCampaigns = (int) fetch_value('SELECT COUNT(*) FROM campaign WHERE userID = ?', [$campaign['userID']]);
$related = fetch_all(
    campaign_select() . " WHERE c.categoryID = ? AND c.campaignID <> ? AND s.status = 'Active' ORDER BY c.currentAmount DESC LIMIT 3",
    [$campaign['categoryID'], $id]
);
$cover = media_url($campaign['image']);
$canDonate = $campaign['status'] === 'Active';
$shareUrl = (isset($_SERVER['HTTP_HOST']) ? ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST']) : '') . url('campaign.php', ['id' => $id]);

$pageTitle = $campaign['title'];
$pageDescription = excerpt($campaign['description'], 155);
require __DIR__ . '/includes/partials/header.php';
?>

<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="<?= url('campaigns.php') ?>">Discover</a> <?= icon('chevron-right') ?>
        <a href="<?= url('campaigns.php', ['category' => $campaign['categorySlug']]) ?>"><?= e($campaign['categoryName']) ?></a> <?= icon('chevron-right') ?>
        <span><?= e($campaign['title']) ?></span>
    </nav>

    <?php if ($campaign['status'] === 'Suspended'): ?>
        <div class="notice-bar warning"><?= icon('alert') ?> This campaign has been suspended by an administrator and is hidden from the public.</div>
    <?php elseif ($campaign['status'] === 'Cancelled'): ?>
        <div class="notice-bar warning"><?= icon('alert') ?> This campaign was cancelled and no longer accepts donations.</div>
    <?php elseif ($campaign['status'] === 'Completed'): ?>
        <div class="notice-bar info"><?= icon('check-circle') ?> This campaign is completed. Thank you to everyone who contributed!</div>
    <?php endif; ?>

    <div class="detail-grid">
        <article>
            <h1 class="detail-title"><?= e($campaign['title']) ?></h1>
            <div class="detail-meta">
                <span class="chip"><?= icon($campaign['categoryIcon']) ?> <?= e($campaign['categoryName']) ?></span>
                <span><?= icon('calendar') ?> Started <?= e(format_date($campaign['createdAt'])) ?></span>
                <span><?= icon('users') ?> <?= (int) $campaign['donorCount'] ?> donations</span>
                <?= status_badge($campaign['status']) ?>
            </div>

            <div class="detail-cover">
                <?php if ($cover): ?>
                    <img src="<?= e($cover) ?>" alt="<?= e($campaign['title']) ?>" onerror="this.remove()">
                <?php endif; ?>
            </div>

            <div class="card mobile-donate">
                <div class="row"><strong><?= money($campaign['currentAmount'], $cur) ?></strong><span class="text-muted">of <?= money($campaign['goalAmount'], $cur) ?> · <?= $pct ?>%</span></div>
                <div class="progress"><span style="--value: <?= $pct ?>%"></span></div>
                <?php if ($canDonate): ?>
                    <a class="btn btn-primary btn-block" href="<?= url('donate.php', ['id' => $id]) ?>"><?= icon('heart') ?> Donate now</a>
                <?php endif; ?>
            </div>

            <div class="organizer">
                <?= avatar($campaign['ownerName'], $campaign['ownerImage'], 'lg') ?>
                <div>
                    <strong><a href="<?= url('profile.php', ['u' => $campaign['ownerUsername']]) ?>" style="color:inherit"><?= e($campaign['ownerName']) ?></a> is organizing this campaign</strong>
                    <small>@<?= e($campaign['ownerUsername']) ?> · <?= $ownerCampaigns ?> <?= $ownerCampaigns === 1 ? 'campaign' : 'campaigns' ?> on RaiseUp</small>
                </div>
            </div>

            <h2 class="detail-section-title mt-0">About this campaign</h2>
            <div class="prose">
                <?php foreach (preg_split('/\R{2,}/', trim($campaign['description'])) as $para): ?>
                    <p><?= nl2br(e($para)) ?></p>
                <?php endforeach; ?>
            </div>

            <h2 class="detail-section-title">Recent supporters</h2>
            <?php if ($supporters): ?>
                <ul class="supporters">
                    <?php foreach ($supporters as $s): $name = $s['isAnonymous'] ? 'Anonymous' : $s['name']; ?>
                        <li class="supporter">
                            <?= avatar($name, $s['isAnonymous'] ? null : $s['image'], 'md') ?>
                            <div class="who">
                                <strong><?= e($name) ?></strong>
                                <small> · <?= e(time_ago($s['createdAt'])) ?></small>
                                <?php if ($s['message']): ?><q><?= e($s['message']) ?></q><?php endif; ?>
                            </div>
                            <span class="amount"><?= money($s['amount'], $cur) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state" style="padding: 2.5rem 1.5rem">
                    <span class="empty-icon"><?= icon('heart') ?></span>
                    <h3>Be the first supporter</h3>
                    <p>No one has donated yet. Your contribution could be the spark this campaign needs.</p>
                </div>
            <?php endif; ?>
        </article>

        <aside>
            <div class="card donate-card">
                <div class="raised"><?= money($campaign['currentAmount'], $cur) ?></div>
                <p class="goal">raised of <strong><?= money($campaign['goalAmount'], $cur) ?></strong> goal</p>
                <div class="progress progress-lg" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Funding progress">
                    <span style="--value: <?= $pct ?>%"></span>
                </div>
                <div class="figures">
                    <div><strong><?= $pct ?>%</strong><span>funded</span></div>
                    <div><strong><?= (int) $campaign['donorCount'] ?></strong><span>donations</span></div>
                    <div><strong><?= $topDonation ? money($topDonation['amount'], $cur, true) : '—' ?></strong><span>top gift</span></div>
                </div>
                <div class="actions">
                    <?php if ($canDonate): ?>
                        <a class="btn btn-primary btn-lg btn-block" href="<?= url('donate.php', ['id' => $id]) ?>"><?= icon('heart') ?> Donate now</a>
                    <?php else: ?>
                        <span class="btn btn-lg btn-block" aria-disabled="true">Not accepting donations</span>
                    <?php endif; ?>
                    <button class="btn btn-block" type="button" data-copy="<?= e($shareUrl) ?>"><?= icon('share') ?> <span>Share campaign</span></button>
                </div>
                <p class="note"><?= icon('shield') ?> Secure demo checkout · No real charges</p>

                <?php if ($isOwner): ?>
                    <div class="owner-panel">
                        <h4><?= icon('user') ?> You're the organizer</h4>
                        <div class="btn-row">
                            <a class="btn btn-sm" href="<?= url('create-campaign.php', ['edit' => $id]) ?>"><?= icon('edit') ?> Edit campaign</a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (is_admin()): ?>
                    <div class="owner-panel">
                        <h4><?= icon('shield') ?> Admin controls</h4>
                        <form class="btn-row" method="post" action="<?= url('admin/campaigns.php') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="campaign_id" value="<?= $id ?>">
                            <input type="hidden" name="return" value="<?= e(current_url()) ?>">
                            <?php if ($campaign['status'] === 'Active'): ?>
                                <button class="btn btn-sm btn-danger" name="status" value="3"><?= icon('pause') ?> Suspend</button>
                                <button class="btn btn-sm" name="status" value="2"><?= icon('check') ?> Mark completed</button>
                            <?php else: ?>
                                <button class="btn btn-sm btn-success" name="status" value="1"><?= icon('play') ?> Reactivate</button>
                            <?php endif; ?>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </aside>
    </div>

    <?php if ($related): ?>
        <section class="section" style="padding-bottom: 0">
            <div class="section-head">
                <div>
                    <span class="eyebrow">More like this</span>
                    <h2>Other <?= e(strtolower($campaign['categoryName'])) ?> campaigns</h2>
                </div>
            </div>
            <div class="campaign-grid">
                <?php foreach ($related as $c): ?>
                    <?php require __DIR__ . '/includes/partials/campaign-card.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/partials/footer.php'; ?>
