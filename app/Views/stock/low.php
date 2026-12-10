<?php use App\Core\Auth; ?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Low stock</h1>
        <p class="text-sm text-slate-500">Products at or below their reorder level<?= Auth::branchId() ? ' in this branch' : ' in any branch' ?>.</p>
    </div>
    <?php if (can('stock.in') && Auth::branchId()): ?><a href="<?= url('/stock/in') ?>" class="btn-primary">Receive stock</a><?php endif; ?>
</div>

<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>SKU</th><th>Product</th><th>Category</th><?php if (!Auth::branchId()): ?><th>Branch</th><?php endif; ?><th class="text-right">In stock</th><th class="text-right">Reorder level</th><th></th></tr></thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="7" class="py-10 text-center text-slate-400">Nothing is low on stock. 👍</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td class="font-mono text-xs text-slate-500"><?= e($r['sku']) ?></td>
                <td><a class="font-medium text-slate-800 hover:text-brand-600" href="<?= url('/products/' . (int) $r['id']) ?>"><?= e($r['name']) ?></a></td>
                <td><?= e($r['category_name']) ?></td>
                <?php if (!Auth::branchId()): ?><td><?= e($r['branch_name']) ?></td><?php endif; ?>
                <td class="text-right"><span class="<?= $r['quantity'] <= 0 ? 'badge-red' : 'badge-yellow' ?>"><?= (int) $r['quantity'] ?></span></td>
                <td class="text-right tabular-nums"><?= (int) $r['reorder_level'] ?></td>
                <td class="text-right"><?php if (can('stock.in') && Auth::branchId()): ?><a class="btn-light btn-sm" href="<?= url('/stock/in', ['product' => (int) $r['id']]) ?>">Receive</a><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
