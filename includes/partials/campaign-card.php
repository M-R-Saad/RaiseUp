<?php
/** @var array $c  A row from campaign_select(). */
$link = url('campaign.php', ['id' => $c['campaignID']]);
$pct = percent($c['currentAmount'], $c['goalAmount']);
$img = media_url($c['image']);
?>
<article class="campaign-card reveal">
    <a class="campaign-card-media" href="<?= $link ?>" tabindex="-1" aria-hidden="true">
        <?php if ($img): ?>
            <img src="<?= e($img) ?>" alt="" loading="lazy" onerror="this.remove()">
        <?php endif; ?>
        <span class="chip chip-glass"><?= e($c['categoryName']) ?></span>
        <?php if ($c['status'] !== 'Active'): ?>
            <?= status_badge($c['status']) ?>
        <?php endif; ?>
    </a>
    <div class="campaign-card-body">
        <h3 class="campaign-card-title"><a href="<?= $link ?>"><?= e($c['title']) ?></a></h3>
        <p class="campaign-card-owner">
            <?= avatar($c['ownerName'], $c['ownerImage'], 'xs') ?>
            <span>by <strong><?= e($c['ownerName']) ?></strong></span>
        </p>
        <p class="campaign-card-excerpt"><?= e(excerpt($c['description'], 150)) ?></p>
        <div class="campaign-card-funding">
            <div class="progress" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Funding progress">
                <span style="--value: <?= $pct ?>%"></span>
            </div>
            <div class="campaign-card-stats">
                <span><strong><?= money($c['currentAmount'], $c['currency']) ?></strong> of <?= money($c['goalAmount'], $c['currency'], true) ?></span>
                <span class="pct"><?= $pct ?>%</span>
            </div>
            <div class="campaign-card-meta">
                <span><?= icon('users') ?> <?= (int) $c['donorCount'] ?> <?= (int) $c['donorCount'] === 1 ? 'donation' : 'donations' ?></span>
                <span><?= icon('clock') ?> <?= e(time_ago($c['createdAt'])) ?></span>
            </div>
        </div>
    </div>
</article>
