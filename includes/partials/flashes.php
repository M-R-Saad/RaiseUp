<?php
$flashes = take_flashes();
if (!$flashes) {
    return;
}
$icons = ['success' => 'check-circle', 'error' => 'alert', 'warning' => 'alert', 'info' => 'info'];
?>
<div class="flash-stack" role="status" aria-live="polite">
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= icon($icons[$flash['type']] ?? 'info') ?>
            <span><?= e($flash['message']) ?></span>
            <button type="button" class="alert-close" aria-label="Dismiss"><?= icon('x') ?></button>
        </div>
    <?php endforeach; ?>
</div>
