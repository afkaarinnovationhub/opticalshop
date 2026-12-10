<?php /** @var App\Core\Paginator $pager */ ?>
<?php if ($pager->total > 0): ?>
<div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-sm text-slate-500">
    <div>Showing <?= $pager->from() ?>–<?= $pager->to() ?> of <?= $pager->total ?></div>
    <?php if ($pager->pages > 1): ?>
    <div class="flex items-center gap-1">
        <?php if ($pager->page > 1): ?>
            <a class="btn-light btn-sm" href="<?= e($pager->url($pager->page - 1)) ?>">&larr; Prev</a>
        <?php endif; ?>
        <span class="px-2">Page <?= $pager->page ?> / <?= $pager->pages ?></span>
        <?php if ($pager->page < $pager->pages): ?>
            <a class="btn-light btn-sm" href="<?= e($pager->url($pager->page + 1)) ?>">Next &rarr;</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
