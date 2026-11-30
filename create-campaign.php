<?php
require __DIR__ . '/includes/bootstrap.php';

$me = require_login();
$editId = (int) input('edit');
$campaign = null;

if ($editId) {
    $campaign = find_campaign($editId);
    if (!$campaign || ((int) $campaign['userID'] !== (int) $me['id'] && !is_admin())) {
        flash('error', "You can't edit that campaign.");
        redirect('profile.php');
    }
}

// Donors can switch their account to a fundraiser account in one click.
if (is_post() && input('action') === 'become_fundraiser') {
    verify_csrf();
    if ((int) $me['roleID'] === ROLE_DONOR) {
        query('UPDATE user_info SET roleID = ? WHERE id = ?', [ROLE_FUNDRAISER, $me['id']]);
        flash('success', "You're now a fundraiser. Let's create your first campaign!");
    }
    redirect('create-campaign.php');
}

$currencies = config('currencies');
$errors = [];

if (is_post() && can_fundraise()) {
    verify_csrf();
    $title = (string) input('title');
    $goal = (float) input('goal');
    $currency = (string) input('currency');
    $categoryId = (int) input('category');
    $description = str_replace("\r\n", "\n", (string) input('description'));
    $imageUrl = (string) input('image_url');

    if (mb_strlen($title) < 8 || mb_strlen($title) > 120) {
        $errors['title'] = 'Give your campaign a title between 8 and 120 characters.';
    }
    if ($goal < 100 || $goal > 100000000) {
        $errors['goal'] = 'Set a goal between 100 and 100,000,000.';
    }
    if (!isset($currencies[$currency])) {
        $errors['currency'] = 'Choose a currency.';
    }
    if (!in_array($categoryId, array_map('intval', array_column(categories(), 'categoryID')), true)) {
        $errors['category'] = 'Choose a category.';
    }
    if (mb_strlen($description) < 50) {
        $errors['description'] = 'Tell supporters a bit more (at least 50 characters).';
    } elseif (mb_strlen($description) > 5000) {
        $errors['description'] = 'Keep the description under 5,000 characters.';
    }
    $validImageUrl = filter_var($imageUrl, FILTER_VALIDATE_URL) && preg_match('~^https?://~i', $imageUrl);
    if ($imageUrl !== '' && !$validImageUrl) {
        $errors['image'] = 'The image link must be a full http(s) URL.';
    }

    $image = $campaign['image'] ?? null;
    if (!$errors) {
        try {
            $uploaded = store_upload('image_file', 'campaigns');
            $image = $uploaded ?? ($imageUrl !== '' ? $imageUrl : $image);
        } catch (RuntimeException $e) {
            $errors['image'] = $e->getMessage();
        }
    }
    if (!$errors && !$image) {
        $errors['image'] = 'Add a cover image: upload one or paste a link.';
    }

    if (!$errors) {
        if ($campaign) {
            query(
                'UPDATE campaign SET title = ?, description = ?, goalAmount = ?, currency = ?, categoryID = ?, image = ? WHERE campaignID = ?',
                [$title, $description, $goal, $currency, $categoryId, $image, $campaign['campaignID']]
            );
            flash('success', 'Your changes have been saved.');
            redirect(url('campaign.php', ['id' => $campaign['campaignID']]));
        }
        query(
            'INSERT INTO campaign (userID, title, description, goalAmount, currentAmount, statusID, categoryID, currency, image) VALUES (?, ?, ?, ?, 0, 1, ?, ?, ?)',
            [$me['id'], $title, $description, $goal, $categoryId, $currency, $image]
        );
        $newId = (int) db()->lastInsertId();
        flash('success', 'Your campaign is live! Share it with your community to get your first donations.');
        redirect(url('campaign.php', ['id' => $newId]));
    }
}

$v = [
    'title'       => old('title', $campaign['title'] ?? ''),
    'goal'        => old('goal', isset($campaign) ? (string) (float) $campaign['goalAmount'] : ''),
    'currency'    => old('currency', $campaign['currency'] ?? '$'),
    'category'    => (int) old('category', (string) ($campaign['categoryID'] ?? 0)),
    'description' => old('description', $campaign['description'] ?? ''),
    'image_url'   => old('image_url', isset($campaign['image']) && preg_match('~^https?://~', $campaign['image']) ? $campaign['image'] : ''),
];
$currentImage = media_url($campaign['image'] ?? null);
$field = fn(string $n) => isset($errors[$n]) ? ' has-error' : '';
$err = fn(string $n) => isset($errors[$n]) ? '<p class="error-text">' . e($errors[$n]) . '</p>' : '';

$pageTitle = $campaign ? 'Edit campaign' : 'Start a campaign';
require __DIR__ . '/includes/partials/header.php';
?>

<section class="page-hero">
    <div class="container">
        <span class="eyebrow"><?= $campaign ? 'Edit campaign' : 'Start a campaign' ?></span>
        <h1><?= $campaign ? 'Update your campaign' : 'Bring your idea to life' ?></h1>
        <p><?= $campaign ? 'Keep your supporters in the loop. Changes are visible immediately.' : 'A clear story, a realistic goal and a great photo are the three ingredients of a successful campaign.' ?></p>
    </div>
</section>

<div class="container" style="margin-top: 2.5rem">
<?php if (!can_fundraise()): ?>
    <div class="card card-body container-narrow" style="text-align:center; padding: 3rem 2rem">
        <span class="empty-icon" style="display:inline-grid;place-items:center;width:72px;height:72px;border-radius:22px;background:var(--violet-50);color:var(--violet-600);margin-bottom:1.25rem"><?= icon('flag', 'icon-lg') ?></span>
        <h2>Switch to a fundraiser account</h2>
        <p class="text-muted" style="max-width:480px;margin:0 auto 1.75rem">Your account is set up for donating. Become a fundraiser to create campaigns. You'll still be able to donate to others, too.</p>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="become_fundraiser">
            <button class="btn btn-primary btn-lg" type="submit"><?= icon('sparkles') ?> Become a fundraiser</button>
        </form>
    </div>
<?php else: ?>
    <div class="form-layout">
        <form class="card card-body" method="post" enctype="multipart/form-data" data-campaign-form novalidate>
            <?= csrf_field() ?>
            <?php if ($errors): ?>
                <div class="alert alert-error" style="margin-bottom: 1.5rem"><?= icon('alert') ?> <span>Please fix the highlighted fields below.</span></div>
            <?php endif; ?>

            <div class="form-section">
                <h3>The basics</h3>
                <p class="help">What are you raising money for, and how much do you need?</p>
                <div class="field<?= $field('title') ?>">
                    <label class="label" for="title">Campaign title <small data-counter-for="title"></small></label>
                    <input class="input" id="title" name="title" maxlength="120" value="<?= e($v['title']) ?>" placeholder="e.g. Clean water for 500 families in Sylhet" data-counter required>
                    <?= $err('title') ?>
                </div>
                <div class="field<?= $field('currency') ?>">
                    <span class="label">Currency</span>
                    <div class="choice-grid" style="grid-template-columns: repeat(4, 1fr)">
                        <?php foreach ($currencies as $sym => $code): ?>
                            <label class="choice choice-compact">
                                <input type="radio" name="currency" value="<?= e($sym) ?>" <?= $v['currency'] === $sym ? 'checked' : '' ?>>
                                <span class="choice-body"><?= e($sym) ?> <?= e($code) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?= $err('currency') ?>
                </div>
                <div class="field<?= $field('goal') ?>">
                    <label class="label" for="goal">Funding goal</label>
                    <div class="input-group">
                        <?= icon('target') ?>
                        <input class="input" id="goal" name="goal" type="number" min="100" step="1" inputmode="numeric" value="<?= e($v['goal']) ?>" placeholder="10000" required>
                    </div>
                    <?= $err('goal') ?: '<p class="help">Pick a realistic amount. You can always raise more than your goal.</p>' ?>
                </div>
            </div>

            <div class="form-section">
                <h3>Category</h3>
                <p class="help">Helps the right people discover your campaign.</p>
                <div class="field<?= $field('category') ?>">
                    <div class="choice-grid" style="grid-template-columns: repeat(auto-fill, minmax(170px, 1fr))">
                        <?php foreach (categories() as $cat): ?>
                            <label class="choice">
                                <input type="radio" name="category" value="<?= (int) $cat['categoryID'] ?>" data-label="<?= e($cat['categoryName']) ?>" <?= $v['category'] === (int) $cat['categoryID'] ? 'checked' : '' ?>>
                                <span class="choice-body"><?= icon($cat['icon']) ?><strong><?= e($cat['categoryName']) ?></strong></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?= $err('category') ?>
                </div>
            </div>

            <div class="form-section">
                <h3>Your story</h3>
                <p class="help">Explain the purpose, your goals and how the money will be used. Leave a blank line between paragraphs.</p>
                <div class="field<?= $field('description') ?>">
                    <label class="label" for="description">Description <small data-counter-for="description"></small></label>
                    <textarea class="textarea" id="description" name="description" maxlength="5000" rows="9" data-counter placeholder="Tell people why this matters…" required><?= e($v['description']) ?></textarea>
                    <?= $err('description') ?>
                </div>
            </div>

            <div class="form-section">
                <h3>Cover image</h3>
                <p class="help">A bright, landscape photo works best (at least 1200×750).</p>
                <div class="field<?= $field('image') ?>">
                    <label class="upload-zone" data-upload-zone>
                        <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif" aria-label="Upload cover image">
                        <?= icon('upload') ?>
                        <span><strong>Click to upload</strong> or drag and drop<br><small>JPG, PNG, WebP or GIF · up to 5 MB</small></span>
                        <?php if ($currentImage): ?><img class="preview" src="<?= e($currentImage) ?>" alt=""><?php endif; ?>
                    </label>
                    <div class="or-divider">or paste a link</div>
                    <div class="input-group">
                        <?= icon('link') ?>
                        <input class="input" name="image_url" type="url" value="<?= e($v['image_url']) ?>" placeholder="https://images.pexels.com/…" aria-label="Image link">
                    </div>
                    <?= $err('image') ?>
                </div>
            </div>

            <div class="form-section" style="display:flex; gap:.75rem; justify-content:flex-end; flex-wrap:wrap">
                <a class="btn btn-lg" href="<?= $campaign ? url('campaign.php', ['id' => $campaign['campaignID']]) : url('index.php') ?>">Cancel</a>
                <button class="btn btn-primary btn-lg" type="submit"><?= $campaign ? icon('check') . ' Save changes' : icon('flag') . ' Launch campaign' ?></button>
            </div>
        </form>

        <aside class="preview-card">
            <span class="label">Live preview</span>
            <article class="campaign-card" data-campaign-preview>
                <div class="campaign-card-media">
                    <img data-pv="image" src="<?= e($currentImage ?? '') ?>" alt="" <?= $currentImage ? '' : 'hidden' ?>>
                    <span class="chip chip-glass" data-pv="category">Category</span>
                </div>
                <div class="campaign-card-body">
                    <h3 class="campaign-card-title" data-pv="title">Your campaign title</h3>
                    <p class="campaign-card-owner"><?= avatar($me['name'], $me['image'], 'xs') ?> <span>by <strong><?= e($me['name']) ?></strong></span></p>
                    <p class="campaign-card-excerpt" data-pv="excerpt"></p>
                    <div class="campaign-card-funding">
                        <div class="progress"><span style="--value: <?= $campaign ? percent($campaign['currentAmount'], $campaign['goalAmount']) : 0 ?>%"></span></div>
                        <div class="campaign-card-stats">
                            <span><strong><?= money($campaign['currentAmount'] ?? 0, $v['currency']) ?></strong> of <span data-pv="goal"></span></span>
                        </div>
                    </div>
                </div>
            </article>
            <div class="card tips">
                <h4><?= icon('sparkles') ?> Tips for success</h4>
                <ul>
                    <li>Lead with the impact: who benefits and how.</li>
                    <li>Be specific about how funds will be spent.</li>
                    <li>Share your campaign within the first 48 hours.</li>
                </ul>
            </div>
        </aside>
    </div>
<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/partials/footer.php'; ?>
