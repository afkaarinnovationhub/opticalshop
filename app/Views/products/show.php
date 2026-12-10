<?php
use App\Core\Auth;
use App\Models\Product;
use App\Services\Stock;

$p = $product;
$showCost = can('products.manage');
$lens = Product::lensSummary($p['attrs']);
$branchQty = Auth::branchId() ? Stock::quantity(Auth::branchId(), (int) $p['id']) : null;
?>
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div>
        <a href="<?= url('/products') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Products</a>
        <h1 class="page-title mt-1"><?= e($p['name']) ?></h1>
        <p class="text-sm text-slate-500"><span class="font-mono"><?= e($p['sku']) ?></span> · <?= e($p['category_name']) ?><?= $p['active'] ? '' : ' · <span class="badge-gray">Inactive</span>' ?></p>
    </div>
    <div class="flex flex-wrap gap-2">
        <?php if ($p['track_stock'] && can('stock.in')): ?><a href="<?= url('/stock/in', ['product' => (int) $p['id']]) ?>" class="btn-light">Receive stock</a><?php endif; ?>
        <?php if ($p['track_stock'] && can('stock.adjust')): ?><a href="<?= url('/stock/adjust', ['product' => (int) $p['id']]) ?>" class="btn-light">Adjust stock</a><?php endif; ?>
        <?php if (can('products.manage')): ?>
            <a href="<?= url('/products/' . (int) $p['id'] . '/edit') ?>" class="btn-primary">Edit</a>
            <form method="post" action="<?= url('/products/' . (int) $p['id'] . '/delete') ?>" data-confirm="Delete <?= e($p['name']) ?>? It will disappear from lists and POS. Past sales keep their records.">
                <?= csrf_field() ?><button class="btn-light text-red-600">Delete</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6">
        <div class="card card-body">
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Sale price</dt><dd class="text-lg font-semibold"><?= money($p['sale_price']) ?></dd></div>
                <?php if ($showCost): ?>
                    <div class="flex justify-between"><dt class="text-slate-500">Cost price</dt><dd><?= money($p['cost_price']) ?></dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Margin</dt><dd><?= money($p['sale_price'] - $p['cost_price']) ?><?= $p['sale_price'] > 0 ? ' <span class="text-slate-400">(' . round(($p['sale_price'] - $p['cost_price']) / $p['sale_price'] * 100) . '%)</span>' : '' ?></dd></div>
                <?php endif; ?>
                <?php foreach (['brand' => 'Brand', 'model' => 'Model', 'color' => 'Color', 'size' => 'Size', 'barcode' => 'Barcode'] as $k => $label): if (!$p[$k]) continue; ?>
                    <div class="flex justify-between"><dt class="text-slate-500"><?= $label ?></dt><dd><?= e($p[$k]) ?></dd></div>
                <?php endforeach; ?>
                <?php if ($p['track_stock']): ?><div class="flex justify-between"><dt class="text-slate-500">Reorder level</dt><dd><?= (int) $p['reorder_level'] ?: '—' ?></dd></div><?php endif; ?>
            </dl>
            <?php if ($lens): ?><div class="mt-4 rounded-lg bg-brand-50 px-3 py-2 text-sm text-brand-800"><?= e($lens) ?></div><?php endif; ?>
            <?php if ($p['description']): ?><p class="mt-4 whitespace-pre-line text-sm text-slate-600"><?= e($p['description']) ?></p><?php endif; ?>
        </div>

        <div class="card">
            <div class="border-b border-slate-200 px-5 py-3"><h2 class="font-semibold text-slate-800">Stock by branch</h2></div>
            <?php if (!$p['track_stock']): ?>
                <p class="px-5 py-4 text-sm text-slate-500">Stock is not tracked for this item (service).</p>
            <?php else: ?>
                <ul class="divide-y divide-slate-100 text-sm">
                    <?php foreach ($stock as $s): ?>
                        <li class="flex justify-between px-5 py-2.5 <?= Auth::branchId() === (int) $s['id'] ? 'bg-brand-50/50 font-medium' : '' ?>">
                            <span><?= e($s['name']) ?></span>
                            <span class="tabular-nums <?= $s['quantity'] <= 0 ? 'text-red-600' : '' ?>"><?= (int) $s['quantity'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="card lg:col-span-2">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
            <h2 class="font-semibold text-slate-800">Recent stock movements<?= Auth::branchId() ? '' : ' (all branches)' ?></h2>
            <a class="text-sm text-brand-600 hover:underline" href="<?= url('/stock/movements', ['product' => (int) $p['id']]) ?>">Full ledger &rarr;</a>
        </div>
        <?php if (!$movements): ?>
            <p class="px-5 py-8 text-center text-sm text-slate-400">No stock movements yet.</p>
        <?php else: ?>
            <?php $showBranch = !Auth::branchId(); include BASE_DIR . '/app/Views/stock/_movements_table.php'; ?>
        <?php endif; ?>
    </div>
</div>
