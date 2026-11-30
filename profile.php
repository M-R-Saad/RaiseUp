<?php
require __DIR__ . '/includes/bootstrap.php';

$username = (string) input('u');
$me = current_user();

if ($username !== '') {
    $user = fetch_one('SELECT u.*, r.roleName FROM user_info u JOIN roles r ON r.roleID = u.roleID WHERE u.username = ?', [$username]);
    if (!$user) {
        flash('error', "We couldn't find that profile.");
        redirect('campaigns.php');
    }
} else {
    $user = require_login();
}

$isSelf = $me && (int) $me['id'] === (int) $user['id'];
$visibleStatuses = $isSelf || is_admin() ? "('Active', 'Completed', 'Suspended', 'Cancelled')" : "('Active', 'Completed')";

$campaigns = fetch_all(
    campaign_select() . " WHERE c.userID = ? AND s.status IN $visibleStatuses ORDER BY c.createdAt DESC",
    [$user['id']]
);
$donations = $isSelf ? fetch_all(
    'SELECT d.*, c.title, c.currency, c.image FROM donation d JOIN campaign c ON c.campaignID = d.campaignID
      WHERE d.userID = ? ORDER BY d.createdAt DESC LIMIT 50',
    [$user['id']]
) : [];

$raised = array_sum(array_map(fn($c) => (float) $c['currentAmount'], $campaigns));
$given = (float) fetch_value('SELECT COALESCE(SUM(amount), 0) FROM donation WHERE userID = ?', [$user['id']]);
$givenCount = (int) fetch_value('SELECT COUNT(*) FROM donation WHERE userID = ?', [$user['id']]);
$supported = (int) fetch_value('SELECT COUNT(DISTINCT campaignID) FROM donation WHERE userID = ?', [$user['id']]);

$showCampaignsFirst = $campaigns || !$isSelf;

$pageTitle = $isSelf ? 'My profile' : $user['name'];
require __DIR__ . '/includes/partials/header.php';
?>

<div class="profile-cover"></div>
<div class="container">
    <div class="profile-head">
        <?= avatar($user['name'], $user['image'], 'xl') ?>
        <div class="info">
            <h1><?= e($user['name']) ?> <?= role_badge($user['roleName']) ?></h1>
            <span class="handle">@<?= e($user['username']) ?> · Member since <?= e(format_date($user['createdAt'], 'F Y')) ?></span>
        </div>
        <?php if ($isSelf): ?>
            <div class="actions">
                <a class="btn" href="<?= url('settings.php') ?>"><?= icon('settings') ?> Edit profile</a>
                <a class="btn btn-primary" href="<?= url('create-campaign.php') ?>"><?= icon('plus') ?> New campaign</a>
            </div>
        <?php endif; ?>
    </div>

    <div class="profile-grid">
        <aside class="card card-body">
            <h3 style="font-size: 1rem; margin-bottom: 1.25rem">About</h3>
            <ul class="detail-list">
                <?php if ($user['organization']): ?>
                    <li><?= icon('building') ?><div><small>Organization</small><span><?= e($user['organization']) ?></span></div></li>
                <?php endif; ?>
                <?php if ($user['address']): ?>
                    <li><?= icon('map-pin') ?><div><small>Location</small><span><?= e($user['address']) ?></span></div></li>
                <?php endif; ?>
                <?php if ($isSelf): ?>
                    <li><?= icon('mail') ?><div><small>Email</small><span><?= e($user['email']) ?></span></div></li>
                    <li><?= icon('smartphone') ?><div><small>Phone</small><span><?= $user['phone'] ? e($user['phone']) : '<span class="text-muted" style="font-weight:500">Not added</span>' ?></span></div></li>
                <?php endif; ?>
                <li><?= icon('calendar') ?><div><small>Joined</small><span><?= e(format_date($user['createdAt'])) ?></span></div></li>
            </ul>
            <?php if ($isSelf && (!$user['organization'] || !$user['address'] || !$user['phone'])): ?>
                <a class="btn btn-sm btn-block" style="margin-top: 1.5rem" href="<?= url('settings.php') ?>"><?= icon('plus') ?> Complete your profile</a>
            <?php endif; ?>
        </aside>

        <div>
            <div class="mini-stats">
                <div class="mini-stat"><strong><?= money($raised, '$', true) ?></strong><span>Raised by <?= $isSelf ? 'your' : 'their' ?> campaigns</span></div>
                <div class="mini-stat"><strong><?= money($given, '$', true) ?></strong><span>Donated across <?= $givenCount ?> gifts</span></div>
                <div class="mini-stat"><strong><?= $supported ?></strong><span>Campaigns supported</span></div>
            </div>

            <div class="tabs" role="tablist" data-tabs>
                <button class="tab <?= $showCampaignsFirst ? 'is-active' : '' ?>" type="button" role="tab" data-tab="tab-campaigns" aria-selected="<?= $showCampaignsFirst ? 'true' : 'false' ?>">Campaigns (<?= count($campaigns) ?>)</button>
                <?php if ($isSelf): ?>
                    <button class="tab <?= !$showCampaignsFirst ? 'is-active' : '' ?>" type="button" role="tab" data-tab="tab-donations" aria-selected="<?= !$showCampaignsFirst ? 'true' : 'false' ?>">My donations (<?= $givenCount ?>)</button>
                <?php endif; ?>
            </div>

            <div class="tab-panel" id="tab-campaigns" role="tabpanel" <?= $showCampaignsFirst ? '' : 'hidden' ?>>
                <?php if ($campaigns): ?>
                    <?php foreach ($campaigns as $c): $pct = percent($c['currentAmount'], $c['goalAmount']); ?>
                        <div class="campaign-row">
                            <?php if (media_url($c['image'])): ?>
                                <img src="<?= e(media_url($c['image'])) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <span class="thumb"></span>
                            <?php endif; ?>
                            <div class="body">
                                <h4><a href="<?= url('campaign.php', ['id' => $c['campaignID']]) ?>"><?= e($c['title']) ?></a></h4>
                                <div class="meta">
                                    <?= status_badge($c['status']) ?>
                                    <span><?= e($c['categoryName']) ?></span>
                                    <span><?= (int) $c['donorCount'] ?> donations</span>
                                </div>
                                <div class="progress"><span style="--value: <?= $pct ?>%"></span></div>
                            </div>
                            <div class="side">
                                <strong><?= money($c['currentAmount'], $c['currency']) ?></strong>
                                <small class="text-muted"><?= $pct ?>% of <?= money($c['goalAmount'], $c['currency'], true) ?></small>
                                <?php if ($isSelf): ?>
                                    <div style="margin-top:.5rem"><a class="btn btn-xs" href="<?= url('create-campaign.php', ['edit' => $c['campaignID']]) ?>"><?= icon('edit') ?> Edit</a></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <span class="empty-icon"><?= icon('flag') ?></span>
                        <h3><?= $isSelf ? "You haven't started a campaign yet" : 'No campaigns yet' ?></h3>
                        <?php if ($isSelf): ?>
                            <p>Got an idea, a cause or a creative project? Your community is ready to help.</p>
                            <a class="btn btn-primary" href="<?= url('create-campaign.php') ?>">Start a campaign</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($isSelf): ?>
                <div class="tab-panel" id="tab-donations" role="tabpanel" <?= !$showCampaignsFirst ? '' : 'hidden' ?>>
                    <?php if ($donations): ?>
                        <?php foreach ($donations as $d): ?>
                            <div class="campaign-row">
                                <?php if (media_url($d['image'])): ?>
                                    <img src="<?= e(media_url($d['image'])) ?>" alt="" loading="lazy">
                                <?php else: ?>
                                    <span class="thumb"></span>
                                <?php endif; ?>
                                <div class="body">
                                    <h4><a href="<?= url('campaign.php', ['id' => $d['campaignID']]) ?>"><?= e($d['title']) ?></a></h4>
                                    <div class="meta">
                                        <span><?= icon($d['method'] === 'Card' ? 'credit-card' : 'smartphone') ?> <?= $d['method'] === 'Card' ? 'Card' : 'Mobile wallet' ?></span>
                                        <span><?= e(format_date($d['createdAt'])) ?></span>
                                        <?php if ($d['isAnonymous']): ?><span class="badge badge-plain">Anonymous</span><?php endif; ?>
                                    </div>
                                </div>
                                <div class="side"><strong><?= money($d['amount'], $d['currency']) ?></strong><small class="text-muted"><?= e($d['paymentStatus']) ?></small></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <span class="empty-icon"><?= icon('heart') ?></span>
                            <h3>No donations yet</h3>
                            <p>Find a campaign that speaks to you and make your first contribution.</p>
                            <a class="btn btn-primary" href="<?= url('campaigns.php') ?>">Discover campaigns</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/partials/footer.php'; ?>
