<?php
use App\Core\Auth;
use App\Services\Stock;
?>
<div class="mb-6">
    <h1 class="page-title">Stock movements</h1>
    <p class="text-sm text-slate-500">Every stock change, with who did it and why<?= Auth::branchId() ? '' : ' — all branches' ?>.<?= $product ? ' Showing <b>' . e($product['name']) . '</b>.' : '' ?></p>
</div>

<form method="get" action="<?= url('/stock/movements') ?>" class="card card-body mb-4 flex flex-wrap items-end gap-3">
    <?php if ($f['product']): ?><input type="hidden" name="product" value="<?= (int) $f['product'] ?>"><?php endif; ?>
    <div class="min-w-[12rem] flex-1">
        <label class="label" for="q">Product</label>
        <input class="input" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Name or SKU">
    </div>
    <div>
        <label class="label" for="type">Type</label>
        <select class="input" id="type" name="type">
            <option value="">All</option>
            <?php foreach (Stock::TYPES as $k => $label): ?>
                <option value="<?= $k ?>" <?= $f['type'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div><label class="label" for="from">From</label><input class="input" type="date" id="from" name="from" value="<?= e($f['from']) ?>"></div>
    <div><label class="label" for="to">To</label><input class="input" type="date" id="to" name="to" value="<?= e($f['to']) ?>"></div>
    <button class="btn-light">Filter</button>
    <?php if (array_filter($f)): ?><a class="btn-light" href="<?= url('/stock/movements') ?>">Clear</a><?php endif; ?>
</form>

<div class="card">
    <?php if (!$movements): ?>
        <p class="px-5 py-10 text-center text-sm text-slate-400">No movements found.</p>
    <?php else: ?>
        <?php $showBranch = !Auth::branchId(); $showProduct = true; include BASE_DIR . '/app/Views/stock/_movements_table.php'; ?>
    <?php endif; ?>
    <?php include BASE_DIR . '/app/Views/partials/pagination.php'; ?>
</div>
