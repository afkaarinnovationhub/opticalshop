<?php
use App\Core\Auth;
$showCost = can('products.manage');
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Products &amp; stock</h1>
        <p class="text-sm text-slate-500">Stock shown for <?= Auth::branchId() ? 'this branch' : 'all branches (total)' ?>.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <?php if (can('stock.in')): ?><a href="<?= url('/stock/in') ?>" class="btn-light">Receive stock</a><?php endif; ?>
        <?php if (can('products.manage')): ?><a href="<?= url('/products/create') ?>" data-modal class="btn-primary">+ New product</a><?php endif; ?>
    </div>
</div>

<form method="get" action="<?= url('/products') ?>" class="card card-body mb-4 flex flex-wrap items-end gap-3">
    <div class="min-w-[14rem] flex-1">
        <label class="label" for="q">Search</label>
        <input class="input" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Name, SKU, brand, model or barcode" autofocus>
    </div>
    <div>
        <label class="label" for="category">Category</label>
        <select class="input" id="category" name="category">
            <option value="">All</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (string) $f['category'] === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="label" for="stock">Stock</label>
        <select class="input" id="stock" name="stock">
            <option value="">Any</option>
            <option value="low" <?= $f['stock'] === 'low' ? 'selected' : '' ?>>Low stock</option>
            <option value="out" <?= $f['stock'] === 'out' ? 'selected' : '' ?>>Out of stock</option>
        </select>
    </div>
    <div>
        <label class="label" for="status">Status</label>
        <select class="input" id="status" name="status">
            <?php foreach (['active' => 'Active', 'inactive' => 'Inactive', 'all' => 'All'] as $k => $label): ?>
                <option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn-light">Filter</button>
</form>

<div class="card overflow-x-auto">
    <table class="table">
        <thead>
        <tr><th>SKU</th><th>Product</th><th>Category</th><?php if ($showCost): ?><th class="text-right">Cost</th><?php endif; ?><th class="text-right">Price</th><th class="text-right">Stock</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (!$products): ?>
            <tr><td colspan="7" class="py-10 text-center text-slate-400">No products found.</td></tr>
        <?php endif; ?>
        <?php foreach ($products as $p):
            $qty = (int) $p['quantity'];
            $low = $p['track_stock'] && $p['reorder_level'] > 0 && $qty <= $p['reorder_level']; ?>
            <tr class="<?= $p['active'] ? '' : 'opacity-50' ?>">
                <td class="font-mono text-xs text-slate-500"><?= e($p['sku']) ?></td>
                <td>
                    <a class="font-medium text-slate-800 hover:text-brand-600" href="<?= url('/products/' . (int) $p['id']) ?>"><?= e($p['name']) ?></a>
                    <div class="text-xs text-slate-400"><?= e(implode(' · ', array_filter([$p['brand'], $p['model'], $p['color'], $p['size']]))) ?></div>
                </td>
                <td><?= e($p['category_name']) ?></td>
                <?php if ($showCost): ?><td class="text-right tabular-nums text-slate-500"><?= money($p['cost_price']) ?></td><?php endif; ?>
                <td class="text-right font-medium tabular-nums"><?= money($p['sale_price']) ?></td>
                <td class="text-right tabular-nums">
                    <?php if (!$p['track_stock']): ?>
                        <span class="badge-gray">Service</span>
                    <?php elseif ($qty <= 0): ?>
                        <span class="badge-red"><?= $qty ?> · Out</span>
                    <?php elseif ($low): ?>
                        <span class="badge-yellow"><?= $qty ?> · Low</span>
                    <?php else: ?>
                        <span class="font-semibold text-slate-800"><?= $qty ?></span>
                    <?php endif; ?>
                </td>
                <td class="text-right whitespace-nowrap">
                    <?php if (can('products.manage')): ?><a href="<?= url('/products/' . (int) $p['id'] . '/edit') ?>" class="btn-light btn-sm">Edit</a><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php include BASE_DIR . '/app/Views/partials/pagination.php'; ?>
</div>
