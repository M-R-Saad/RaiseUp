<?php
require __DIR__ . '/includes/bootstrap.php';

$stats = platform_stats();

// "Trending": active campaigns with the most donations in the last 14 days.
$featured = fetch_all(
    campaign_select() . "
     LEFT JOIN (SELECT campaignID, COUNT(*) AS recent FROM donation
                WHERE createdAt >= NOW() - INTERVAL 14 DAY GROUP BY campaignID) r ON r.campaignID = c.campaignID
     WHERE s.status = 'Active'
     ORDER BY COALESCE(r.recent, 0) DESC, c.createdAt DESC
     LIMIT 6"
);
$hero = $featured[0] ?? null;

$categoryCounts = fetch_all(
    "SELECT cat.categoryID, cat.categoryName, cat.slug, cat.icon, COUNT(c.campaignID) AS total
       FROM category cat
  LEFT JOIN campaign c ON c.categoryID = cat.categoryID AND c.statusID = 1
   GROUP BY cat.categoryID ORDER BY cat.categoryID"
);

$recentDonors = fetch_all(
    'SELECT u.name, u.image FROM donation d JOIN user_info u ON u.id = d.userID
      WHERE d.isAnonymous = 0 GROUP BY u.id ORDER BY MAX(d.createdAt) DESC LIMIT 5'
);
$latestDonation = fetch_one(
    'SELECT d.amount, d.isAnonymous, d.createdAt, u.name, u.image, c.currency
       FROM donation d JOIN user_info u ON u.id = d.userID JOIN campaign c ON c.campaignID = d.campaignID
   ORDER BY d.createdAt DESC LIMIT 1'
);

$pageTitle = '';
require __DIR__ . '/includes/partials/header.php';
?>

<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="hero-pill"><span>New</span> <?= number_format((int) $stats['campaigns']) ?> campaigns making a difference</span>
            <h1>Empowering dreams, <span class="text-gradient">together.</span></h1>
            <p class="hero-lead">RaiseUp is a community-driven crowdfunding platform. Fund the causes you care about, or bring your own idea to life with the support of people who believe in it.</p>
            <div class="hero-cta">
                <a class="btn btn-primary btn-lg" href="<?= url('campaigns.php') ?>">Explore campaigns <?= icon('arrow-right') ?></a>
                <a class="btn btn-lg" href="<?= url('create-campaign.php') ?>"><?= icon('flag') ?> Start a campaign</a>
            </div>
            <?php if ($recentDonors): ?>
                <div class="hero-proof">
                    <div class="avatar-stack">
                        <?php foreach ($recentDonors as $d): ?>
                            <?= avatar($d['name'], $d['image'], 'sm') ?>
                        <?php endforeach; ?>
                    </div>
                    <span>Joined by <strong><?= number_format((int) $stats['donors']) ?>+ backers</strong> who've given <?= number_format((int) $stats['donations']) ?> times</span>
                </div>
            <?php endif; ?>
        </div>

        <div class="hero-visual" aria-hidden="true">
            <div class="hero-photo">
                <?php if ($hero && media_url($hero['image'])): ?>
                    <img src="<?= e(media_url($hero['image'])) ?>" alt="" onerror="this.remove()">
                <?php endif; ?>
            </div>

            <?php if ($hero): $pct = percent($hero['currentAmount'], $hero['goalAmount']); ?>
                <div class="hero-float hero-float-campaign">
                    <span class="chip chip-glass" style="padding-left:0"><?= icon('trending-up') ?> Trending</span>
                    <h4><?= e(excerpt($hero['title'], 60)) ?></h4>
                    <div class="progress"><span style="--value: <?= $pct ?>%"></span></div>
                    <div class="row"><span><strong><?= money($hero['currentAmount'], $hero['currency']) ?></strong> raised</span><span><?= $pct ?>%</span></div>
                </div>
            <?php endif; ?>

            <?php if ($latestDonation): ?>
                <div class="hero-float hero-float-donation">
                    <?= $latestDonation['isAnonymous'] ? avatar('Anonymous', null, 'md') : avatar($latestDonation['name'], $latestDonation['image'], 'md') ?>
                    <div>
                        <strong><?= $latestDonation['isAnonymous'] ? 'Someone' : e(strtok($latestDonation['name'], ' ')) ?> donated <?= money($latestDonation['amount'], $latestDonation['currency']) ?></strong>
                        <small><?= e(time_ago($latestDonation['createdAt'])) ?></small>
                    </div>
                </div>
            <?php endif; ?>

            <div class="hero-float hero-float-bird">
                <img src="<?= asset('img/logo-mark.png') ?>" alt="">
            </div>
        </div>
    </div>
</section>

<section class="stats-band">
    <div class="container">
        <div class="stats-grid">
            <div class="stat"><strong data-count="<?= (int) $stats['raised'] ?>" data-prefix="$"><?= money($stats['raised']) ?></strong><span>Raised for good causes</span></div>
            <div class="stat"><strong data-count="<?= (int) $stats['donations'] ?>"><?= number_format((int) $stats['donations']) ?></strong><span>Donations made</span></div>
            <div class="stat"><strong data-count="<?= (int) $stats['campaigns'] ?>"><?= number_format((int) $stats['campaigns']) ?></strong><span>Campaigns launched</span></div>
            <div class="stat"><strong data-count="<?= (int) $stats['donors'] ?>"><?= number_format((int) $stats['donors']) ?></strong><span>Generous backers</span></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Browse by cause</span>
                <h2>Find something you care about</h2>
            </div>
            <a class="btn btn-sm" href="<?= url('campaigns.php') ?>">All campaigns <?= icon('arrow-right') ?></a>
        </div>
        <div class="category-grid">
            <?php foreach ($categoryCounts as $cat): ?>
                <a class="category-tile reveal" href="<?= url('campaigns.php', ['category' => $cat['slug']]) ?>">
                    <span class="tile-icon"><?= icon($cat['icon']) ?></span>
                    <span><?= e($cat['categoryName']) ?><small><?= (int) $cat['total'] ?> active <?= (int) $cat['total'] === 1 ? 'campaign' : 'campaigns' ?></small></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" style="padding-top: 0">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Trending this week</span>
                <h2>Campaigns gaining momentum</h2>
                <p>Real people, real projects. These campaigns received the most support over the last two weeks.</p>
            </div>
            <a class="btn btn-sm" href="<?= url('campaigns.php', ['sort' => 'trending']) ?>">See more <?= icon('arrow-right') ?></a>
        </div>
        <?php if ($featured): ?>
            <div class="campaign-grid">
                <?php foreach ($featured as $c): ?>
                    <?php require __DIR__ . '/includes/partials/campaign-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon"><?= icon('flag') ?></span>
                <h3>No campaigns yet</h3>
                <p>Be the first to start something wonderful.</p>
                <a class="btn btn-primary" href="<?= url('create-campaign.php') ?>">Start a campaign</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section" id="how-it-works" style="background: var(--surface); border-block: 1px solid var(--line)">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">How it works</span>
                <h2>From idea to impact in three steps</h2>
            </div>
        </div>
        <div class="steps">
            <div class="step reveal">
                <span class="step-icon"><?= icon('edit') ?></span>
                <h3>Tell your story</h3>
                <p>Create a campaign in minutes. Set a goal, pick a category, add a cover image and explain why it matters.</p>
            </div>
            <div class="step reveal">
                <span class="step-icon"><?= icon('share') ?></span>
                <h3>Share with your community</h3>
                <p>Send your campaign page to friends, family and supporters. Every share brings new backers to your cause.</p>
            </div>
            <div class="step reveal">
                <span class="step-icon"><?= icon('heart') ?></span>
                <h3>Receive support</h3>
                <p>Backers donate by card or mobile wallet, and you can watch your progress grow in real time.</p>
            </div>
        </div>
    </div>
</section>

<section class="section" id="about">
    <div class="container about-grid">
        <div class="about-media reveal">
            <img src="https://images.pexels.com/photos/7658781/pexels-photo-7658781.jpeg?auto=compress&cs=tinysrgb&w=900" alt="Volunteers working together in a community garden" loading="lazy">
            <div class="quote">“Everyone should have the opportunity to pursue their dreams and create something meaningful.”<small>The RaiseUp mission</small></div>
        </div>
        <div>
            <span class="eyebrow">About RaiseUp</span>
            <h2>Not just another crowdfunding platform</h2>
            <p class="about-lead">We're a community of dreamers and doers. Whether it's a film, a book, a new invention or a social initiative, RaiseUp makes it easy to raise funds and connect with people who share your passion.</p>
            <div class="values">
                <div class="value">
                    <span class="tile-icon"><?= icon('shield') ?></span>
                    <div><h4>Transparent by default</h4><p>Every campaign shows exactly how much has been raised and who's supporting it.</p></div>
                </div>
                <div class="value">
                    <span class="tile-icon"><?= icon('users') ?></span>
                    <div><h4>Community first</h4><p>Backers, creators and nonprofits help each other turn ideas into reality.</p></div>
                </div>
                <div class="value">
                    <span class="tile-icon"><?= icon('globe') ?></span>
                    <div><h4>Meaningful impact</h4><p>From clean water to indie films, contributions go to the purpose they were given for.</p></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <div class="cta-band">
            <div>
                <h2>Have an idea worth funding?</h2>
                <p>Start your campaign today. It's free, takes a few minutes, and your community is waiting.</p>
            </div>
            <div class="actions">
                <a class="btn btn-light btn-lg" href="<?= url('create-campaign.php') ?>">Start a campaign</a>
                <a class="btn btn-outline-light btn-lg" href="<?= url('campaigns.php') ?>">Explore</a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/partials/footer.php'; ?>
