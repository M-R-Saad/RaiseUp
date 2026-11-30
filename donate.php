<?php
require __DIR__ . '/includes/bootstrap.php';

$me = require_login();
$id = (int) input('id');
$campaign = $id ? find_campaign($id) : null;

if (!$campaign || $campaign['status'] !== 'Active') {
    flash('error', 'That campaign is not accepting donations right now.');
    redirect($campaign ? url('campaign.php', ['id' => $id]) : 'campaigns.php');
}

$cur = $campaign['currency'];
$presets = [10, 25, 50, 100, 250];
$errors = [];

if (is_post()) {
    verify_csrf();

    $amount = (float) str_replace(',', '', (string) input('amount'));
    $method = (string) input('method');
    $message = mb_substr((string) input('message'), 0, 280);
    $anonymous = input('anonymous') ? 1 : 0;

    if ($amount < 1) {
        $errors['amount'] = 'Please enter an amount of at least ' . money(1, $cur) . '.';
    } elseif ($amount > 1000000) {
        $errors['amount'] = 'Donations are limited to ' . money(1000000, $cur) . ' per transaction.';
    }

    if ($method === 'Card') {
        $digits = preg_replace('/\D/', '', (string) input('card_number'));
        if (strlen($digits) < 13 || strlen($digits) > 19) {
            $errors['card_number'] = 'Enter a valid card number.';
        }
        if (mb_strlen((string) input('card_name')) < 2) {
            $errors['card_name'] = 'Enter the name on the card.';
        }
        if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', (string) input('card_expiry'), $m)
            || (int) ('20' . $m[2] . $m[1]) < (int) date('Ym')) {
            $errors['card_expiry'] = 'Enter a valid expiry date (MM/YY).';
        }
        if (!preg_match('/^\d{3,4}$/', (string) input('card_cvc'))) {
            $errors['card_cvc'] = 'Enter the 3 or 4 digit security code.';
        }
    } elseif ($method === 'MFS') {
        if (!in_array(input('wallet'), ['bKash', 'Nagad', 'Rocket'], true)) {
            $errors['wallet'] = 'Choose a mobile wallet.';
        }
        if (!preg_match('/^(\+?88)?01\d{9}$/', preg_replace('/[\s-]/', '', (string) input('wallet_phone')))) {
            $errors['wallet_phone'] = 'Enter an 11-digit mobile number, e.g. 01712345678.';
        }
    } else {
        $errors['method'] = 'Choose a payment method.';
    }

    if (!$errors) {
        // Payment details are only validated, never stored: this is a simulated checkout.
        $pdo = db();
        $pdo->beginTransaction();
        try {
            query(
                'INSERT INTO donation (campaignID, userID, amount, method, message, isAnonymous) VALUES (?, ?, ?, ?, ?, ?)',
                [$id, $me['id'], round($amount, 2), $method, $message !== '' ? $message : null, $anonymous]
            );
            query('UPDATE campaign SET currentAmount = currentAmount + ? WHERE campaignID = ?', [round($amount, 2), $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        flash('success', 'Thank you! Your donation of ' . money($amount, $cur) . ' to “' . $campaign['title'] . '” was received.');
        redirect(url('campaign.php', ['id' => $id]));
    }
}

$amountValue = old('amount', (string) ($presets[2]));
$method = old('method', 'Card');
$pct = percent($campaign['currentAmount'], $campaign['goalAmount']);
$field = fn(string $name) => isset($errors[$name]) ? ' has-error' : '';
$err = fn(string $name) => isset($errors[$name]) ? '<p class="error-text">' . e($errors[$name]) . '</p>' : '';

$pageTitle = 'Donate to ' . $campaign['title'];
require __DIR__ . '/includes/partials/header.php';
?>

<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="<?= url('campaign.php', ['id' => $id]) ?>"><?= icon('arrow-left') ?> Back to campaign</a>
    </nav>

    <div class="checkout-grid">
        <form class="card card-body" method="post" data-checkout data-currency="<?= e($cur) ?>" novalidate>
            <?= csrf_field() ?>
            <h1 style="font-size: 2rem">Make a donation</h1>
            <p class="text-muted">You're supporting <strong><?= e($campaign['title']) ?></strong>.</p>

            <?php if ($errors): ?>
                <div class="alert alert-error" style="margin: 1.5rem 0 0"><?= icon('alert') ?> <span>Please fix the highlighted fields and try again.</span></div>
            <?php endif; ?>

            <div class="checkout-block" style="margin-top: 2rem">
                <h2 class="checkout-step"><span>1</span> Choose an amount</h2>
                <div class="amount-grid" role="radiogroup" aria-label="Preset amounts">
                    <?php foreach ($presets as $p): ?>
                        <label class="choice choice-compact">
                            <input type="radio" name="preset" value="<?= $p ?>" <?= (float) $amountValue === (float) $p ? 'checked' : '' ?>>
                            <span class="choice-body"><?= money($p, $cur) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="field<?= $field('amount') ?>">
                    <label class="label" for="amount">Or enter a custom amount</label>
                    <div class="input-group amount-input">
                        <span class="input-prefix"><?= e($cur) ?></span>
                        <input class="input" id="amount" name="amount" type="number" min="1" max="1000000" step="0.01" inputmode="decimal" value="<?= e($amountValue) ?>" required>
                    </div>
                    <?= $err('amount') ?>
                </div>
            </div>

            <div class="checkout-block">
                <h2 class="checkout-step"><span>2</span> Payment method</h2>
                <div class="choice-grid">
                    <label class="choice">
                        <input type="radio" name="method" value="Card" <?= $method === 'Card' ? 'checked' : '' ?>>
                        <span class="choice-body"><?= icon('credit-card') ?><span><strong>Card</strong><small>Visa, Mastercard, Amex</small></span></span>
                    </label>
                    <label class="choice">
                        <input type="radio" name="method" value="MFS" <?= $method === 'MFS' ? 'checked' : '' ?>>
                        <span class="choice-body"><?= icon('smartphone') ?><span><strong>Mobile wallet</strong><small>bKash, Nagad, Rocket</small></span></span>
                    </label>
                </div>
                <?= $err('method') ?>

                <div class="pay-panel" data-pay-panel="Card" <?= $method !== 'Card' ? 'hidden' : '' ?>>
                    <div class="card-preview" aria-hidden="true">
                        <div class="top"><span class="chip-gfx"></span><span>RaiseUp</span></div>
                        <div class="number" data-preview="number">•••• •••• •••• ••••</div>
                        <div class="bottom">
                            <div><small>Card holder</small><span data-preview="name"><?= e($me['name']) ?></span></div>
                            <div><small>Expires</small><span data-preview="expiry">MM/YY</span></div>
                        </div>
                    </div>
                    <div class="field<?= $field('card_number') ?>">
                        <label class="label" for="card_number">Card number</label>
                        <div class="input-group">
                            <?= icon('credit-card') ?>
                            <input class="input" id="card_number" name="card_number" inputmode="numeric" autocomplete="cc-number" placeholder="4242 4242 4242 4242" maxlength="23">
                        </div>
                        <?= $err('card_number') ?>
                    </div>
                    <div class="field<?= $field('card_name') ?>">
                        <label class="label" for="card_name">Name on card</label>
                        <input class="input" id="card_name" name="card_name" autocomplete="cc-name" value="<?= e(old('card_name', $me['name'])) ?>">
                        <?= $err('card_name') ?>
                    </div>
                    <div class="field-row">
                        <div class="field<?= $field('card_expiry') ?>">
                            <label class="label" for="card_expiry">Expiry</label>
                            <input class="input" id="card_expiry" name="card_expiry" inputmode="numeric" autocomplete="cc-exp" placeholder="MM/YY" maxlength="5" value="<?= e(old('card_expiry')) ?>">
                            <?= $err('card_expiry') ?>
                        </div>
                        <div class="field<?= $field('card_cvc') ?>">
                            <label class="label" for="card_cvc">Security code</label>
                            <input class="input" id="card_cvc" name="card_cvc" inputmode="numeric" autocomplete="cc-csc" placeholder="CVC" maxlength="4">
                            <?= $err('card_cvc') ?>
                        </div>
                    </div>
                </div>

                <div class="pay-panel" data-pay-panel="MFS" <?= $method !== 'MFS' ? 'hidden' : '' ?>>
                    <div class="field<?= $field('wallet') ?>">
                        <span class="label">Wallet provider</span>
                        <div class="choice-grid">
                            <?php foreach (['bKash', 'Nagad', 'Rocket'] as $w): ?>
                                <label class="choice choice-compact">
                                    <input type="radio" name="wallet" value="<?= $w ?>" <?= old('wallet', 'bKash') === $w ? 'checked' : '' ?>>
                                    <span class="choice-body"><?= $w ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?= $err('wallet') ?>
                    </div>
                    <div class="field<?= $field('wallet_phone') ?>">
                        <label class="label" for="wallet_phone">Wallet number</label>
                        <div class="input-group">
                            <?= icon('smartphone') ?>
                            <input class="input" id="wallet_phone" name="wallet_phone" inputmode="tel" placeholder="01XXXXXXXXX" value="<?= e(old('wallet_phone', (string) $me['phone'])) ?>">
                        </div>
                        <?= $err('wallet_phone') ?>
                    </div>
                </div>
            </div>

            <div class="checkout-block">
                <h2 class="checkout-step"><span>3</span> Add a message <small class="text-muted" style="font-weight:500; font-size:.85rem">(optional)</small></h2>
                <div class="field">
                    <label class="sr-only" for="message">Message</label>
                    <textarea class="textarea" id="message" name="message" maxlength="280" style="min-height:110px" placeholder="Leave a few words of encouragement for the organizer…"><?= e(old('message')) ?></textarea>
                </div>
                <label class="checkbox" style="margin-top: 1rem">
                    <input type="checkbox" name="anonymous" value="1" <?= old('anonymous') ? 'checked' : '' ?>>
                    <span>Donate anonymously. Your name won't be shown publicly on the campaign.</span>
                </label>
            </div>

            <div class="checkout-block">
                <button class="btn btn-primary btn-lg btn-block" type="submit"><?= icon('lock') ?> Donate <span data-total><?= money((float) $amountValue, $cur) ?></span></button>
            </div>
        </form>

        <aside class="card summary-card">
            <div class="cover">
                <?php if (media_url($campaign['image'])): ?>
                    <img src="<?= e(media_url($campaign['image'])) ?>" alt="" onerror="this.remove()">
                <?php endif; ?>
            </div>
            <div class="card-body">
                <span class="chip chip-glass" style="padding-left:0; box-shadow:none"><?= icon($campaign['categoryIcon']) ?> <?= e($campaign['categoryName']) ?></span>
                <h3 style="margin: .5rem 0 1rem"><?= e($campaign['title']) ?></h3>
                <div class="progress"><span style="--value: <?= $pct ?>%"></span></div>
                <p class="text-muted" style="font-size:.9rem; margin:.6rem 0 0"><strong style="color:var(--ink-900)"><?= money($campaign['currentAmount'], $cur) ?></strong> raised of <?= money($campaign['goalAmount'], $cur) ?> · <?= $pct ?>%</p>
                <div class="summary-lines">
                    <div><span class="text-muted">Your donation</span><span data-total><?= money((float) $amountValue, $cur) ?></span></div>
                    <div><span class="text-muted">Platform fee</span><span><?= money(0, $cur) ?></span></div>
                </div>
                <div class="summary-total"><span>Total</span><strong data-total><?= money((float) $amountValue, $cur) ?></strong></div>
                <div class="secure-note"><?= icon('shield') ?> <span>This is a demo checkout. Card and wallet details are validated but never stored, and no money is charged.</span></div>
            </div>
        </aside>
    </div>
</div>

<?php require __DIR__ . '/includes/partials/footer.php'; ?>
