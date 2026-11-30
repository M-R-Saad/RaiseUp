<?php
/** Compact pagination links. @var array $pg  (from paginate()) */
if ($pg['pages'] <= 1) {
    return;
}
$window = range(max(1, $pg['page'] - 2), min($pg['pages'], $pg['page'] + 2));
?>
<nav class="pagination" aria-label="Pagination">
    <?php if ($pg['page'] > 1): ?>
        <a href="<?= e(query_with(['page' => $pg['page'] - 1])) ?>" aria-label="Previous page"><?= icon('chevron-left') ?></a>
    <?php else: ?>
        <span class="is-disabled"><?= icon('chevron-left') ?></span>
    <?php endif; ?>
    <?php foreach ($window as $i): ?>
        <?php if ($i === $pg['page']): ?>
            <span class="is-current" aria-current="page"><?= $i ?></span>
        <?php else: ?>
            <a href="<?= e(query_with(['page' => $i])) ?>"><?= $i ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($pg['page'] < $pg['pages']): ?>
        <a href="<?= e(query_with(['page' => $pg['page'] + 1])) ?>" aria-label="Next page"><?= icon('chevron-right') ?></a>
    <?php else: ?>
        <span class="is-disabled"><?= icon('chevron-right') ?></span>
    <?php endif; ?>
</nav>
