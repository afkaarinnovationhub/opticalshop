<?php
/** Shared ledger table. Expects $movements, optional $showBranch, $showProduct. */
use App\Services\Stock;

$showBranch = $showBranch ?? false;
$showProduct = $showProduct ?? false;
$typeBadge = ['opening' => 'badge-gray', 'stock_in' => 'badge-green', 'sale' => 'badge-blue', 'return' => 'badge-purple',
              'adjustment' => 'badge-yellow', 'transfer_in' => 'badge-green', 'transfer_out' => 'badge-red'];
?>
<div class="overflow-x-auto">
<table class="table">
    <thead>
    <tr>
        <th>Date</th>
        <?php if ($showProduct): ?><th>Product</th><?php endif; ?>
        <th>Type</th><th class="text-right">Change</th><th class="text-right">Balance</th><th>Reason / reference</th><th>By</th>
        <?php if ($showBranch): ?><th>Branch</th><?php endif; ?>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($movements as $m): ?>
        <tr>
            <td class="whitespace-nowrap text-xs text-slate-500"><?= e(format_datetime($m['created_at'])) ?></td>
            <?php if ($showProduct): ?>
                <td><a class="font-medium text-slate-800 hover:text-brand-600" href="<?= url('/products/' . (int) $m['product_id']) ?>"><?= e($m['product_name']) ?></a>
                    <div class="font-mono text-xs text-slate-400"><?= e($m['sku']) ?></div></td>
            <?php endif; ?>
            <td><span class="<?= $typeBadge[$m['type']] ?? 'badge-gray' ?>"><?= e(Stock::TYPES[$m['type']] ?? $m['type']) ?></span></td>
            <td class="text-right font-semibold tabular-nums <?= $m['quantity'] > 0 ? 'text-emerald-600' : 'text-red-600' ?>"><?= $m['quantity'] > 0 ? '+' : '' ?><?= (int) $m['quantity'] ?></td>
            <td class="text-right tabular-nums"><?= (int) $m['balance_after'] ?></td>
            <td class="max-w-xs text-slate-600"><?= e($m['reason']) ?><?= $m['reference_type'] ? ' <span class="text-xs text-slate-400">(' . e($m['reference_type']) . ' #' . (int) $m['reference_id'] . ')</span>' : '' ?></td>
            <td class="text-xs"><?= e($m['user_name'] ?? '—') ?></td>
            <?php if ($showBranch): ?><td class="text-xs"><?= e($m['branch_name']) ?></td><?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
