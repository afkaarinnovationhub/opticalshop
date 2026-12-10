<?php
use App\Core\Auth;
use App\Models\Purchase;
$isVoid = $p['status'] === 'void';
$newVoucher = (int) input('voucher', 0);
?>
<div class="mb-5 flex flex-wrap items-start justify-between gap-4">
    <div>
        <a href="<?= url('/suppliers/' . (int) $p['supplier_id']) ?>" class="text-sm text-slate-500 hover:text-slate-700">&larr; <?= e($p['supplier_name']) ?></a>
        <h1 class="page-title flex items-center gap-3"><span class="font-mono"><?= e($p['purchase_no']) ?></span>
            <span class="<?= Purchase::BADGES[$p['status']] ?>"><?= Purchase::STATUSES[$p['status']] ?></span>
            <?php if ($p['overdue']): ?><span class="badge-red">Overdue</span><?php endif; ?></h1>
        <p class="text-sm text-slate-500"><?= $p['type'] === 'opening' ? 'Old debt (before the system)' : 'Supplier invoice: <b>' . e($p['supplier_invoice_no'] ?: '—') . '</b>' ?>
            · <?= e(format_date($p['invoice_date'])) ?><?= $p['due_date'] ? ' · due ' . e(format_date($p['due_date'])) : '' ?> · <?= e($p['branch_name']) ?></p>
    </div>
    <a href="<?= url('/purchases/' . (int) $p['id'] . '/print') ?>" target="_blank" class="btn-light">Print</a>
</div>

<?php if ($newVoucher): ?>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
        <span>Payment saved.</span>
        <a class="btn-primary btn-sm" target="_blank" href="<?= url('/supplier-payments/' . $newVoucher . '/print') ?>">Print payment voucher</a>
    </div>
<?php endif; ?>
<?php if ($isVoid): ?>
    <div class="mb-4 rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm">Voided <?= e(format_datetime($p['voided_at'])) ?> by <?= e($p['voided_by_name'] ?? '—') ?> — <?= e($p['void_reason']) ?>. The goods were taken back out of stock.</div>
<?php endif; ?>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <div class="card overflow-x-auto">
            <?php if (!$items): ?>
                <p class="px-5 py-6 text-sm text-slate-500"><?= e($p['notes'] ?: 'No items.') ?></p>
            <?php else: ?>
            <table class="table">
                <thead><tr><th>Item</th><th class="text-right">Qty</th><th class="text-right">Unit cost</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <tr><td><a class="font-medium hover:text-brand-600" href="<?= url('/products/' . (int) $it['product_id']) ?>"><?= e($it['item_name']) ?></a><div class="font-mono text-xs text-slate-400"><?= e($it['sku']) ?></div></td>
                        <td class="text-right tabular-nums"><?= (int) $it['quantity'] ?></td><td class="text-right tabular-nums"><?= money($it['unit_cost']) ?></td>
                        <td class="text-right font-medium tabular-nums"><?= money($it['line_total']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot class="text-sm">
                    <tr><td colspan="3" class="px-4 py-1.5 text-right text-slate-500">Subtotal</td><td class="px-4 py-1.5 text-right tabular-nums"><?= money($p['subtotal']) ?></td></tr>
                    <?php if ($p['discount'] > 0): ?><tr><td colspan="3" class="px-4 py-1.5 text-right text-slate-500">Discount</td><td class="px-4 py-1.5 text-right tabular-nums">−<?= money($p['discount']) ?></td></tr><?php endif; ?>
                    <tr class="text-base font-semibold"><td colspan="3" class="px-4 py-2 text-right">Total</td><td class="px-4 py-2 text-right tabular-nums"><?= money($p['total']) ?></td></tr>
                </tfoot>
            </table>
            <?php endif; ?>
        </div>
        <?php if ($p['notes'] && $items): ?><div class="card card-body text-sm"><span class="text-slate-500">Notes:</span> <?= e($p['notes']) ?></div><?php endif; ?>

        <div class="card">
            <div class="border-b border-slate-200 px-5 py-3"><h2 class="font-semibold text-slate-800">Payments on this invoice</h2></div>
            <?php if (!$payments): ?><p class="px-5 py-4 text-sm text-slate-400">No payments yet.</p><?php else: ?>
            <table class="table">
                <thead><tr><th>Voucher</th><th>Date</th><th>Method</th><th class="text-right">Applied here</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($payments as $pp): ?>
                    <tr class="<?= $pp['status'] === 'void' ? 'opacity-50' : '' ?>">
                        <td class="font-mono text-xs"><?= e($pp['voucher_no']) ?><?= $pp['status'] === 'void' ? ' <span class="badge-gray">Void</span>' : '' ?></td>
                        <td class="text-sm"><?= e(format_datetime($pp['created_at'])) ?></td>
                        <td class="text-sm"><?= e($pp['method_name']) ?><?= $pp['reference'] ? ' · ' . e($pp['reference']) : '' ?></td>
                        <td class="text-right font-medium tabular-nums"><?= money($pp['allocated']) ?></td>
                        <td class="text-right"><a class="btn-light btn-sm" target="_blank" href="<?= url('/supplier-payments/' . (int) $pp['id'] . '/print') ?>">Voucher</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <div class="space-y-6">
        <div class="card card-body">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Total</dt><dd class="font-semibold tabular-nums"><?= money($p['total']) ?></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Paid</dt><dd class="tabular-nums text-emerald-600"><?= money($p['paid']) ?></dd></div>
                <div class="flex justify-between border-t border-slate-200 pt-2 text-lg"><dt>We owe</dt><dd class="font-semibold tabular-nums <?= $p['balance'] > 0 ? 'text-red-600' : '' ?>"><?= money($p['balance']) ?></dd></div>
            </dl>
        </div>

        <?php if (!$isVoid && $p['balance'] > 0): ?>
            <div class="card">
                <div class="border-b border-slate-200 px-5 py-3 text-sm font-semibold text-slate-800">Pay this invoice</div>
                <?php if (!Auth::branchId()): ?><p class="px-5 py-3 text-sm text-amber-700">Choose a branch in the top bar first.</p><?php else: ?>
                <form method="post" action="<?= url('/purchases/' . (int) $p['id'] . '/pay') ?>" class="space-y-3 p-5" data-confirm="Record this payment to <?= e($p['supplier_name']) ?>?">
                    <?= csrf_field() ?>
                    <input class="input text-right text-lg" name="amount" type="number" min="0.01" step="0.01" max="<?= e($p['balance']) ?>" value="<?= e($p['balance']) ?>" required aria-label="Amount">
                    <select class="input" name="method_id" aria-label="Method"><?php foreach ($methods as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?></select>
                    <input class="input" name="reference" maxlength="100" placeholder="Reference (optional)">
                    <button class="btn-primary w-full">Record payment</button>
                </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="card card-body text-sm">
            <div class="text-slate-500">Supplier</div>
            <a class="font-semibold text-slate-800 hover:text-brand-600" href="<?= url('/suppliers/' . (int) $p['supplier_id']) ?>"><?= e($p['supplier_name']) ?></a>
            <div class="text-xs text-slate-500"><?= e($p['supplier_phone']) ?></div>
            <div class="mt-2 text-xs text-slate-400">Recorded by <?= e($p['created_by_name'] ?? '—') ?>, <?= e(format_datetime($p['created_at'])) ?></div>
        </div>

        <?php if (!$isVoid && can('sales.void')): ?>
            <form method="post" action="<?= url('/purchases/' . (int) $p['id'] . '/void') ?>" class="card card-body space-y-2"
                  data-confirm="Void <?= e($p['purchase_no']) ?>?<?= $items ? ' The goods will be taken back out of stock.' : '' ?> This cannot be undone.">
                <?= csrf_field() ?>
                <div class="text-sm font-semibold text-red-700">Void this invoice</div>
                <p class="text-xs text-slate-500">Only possible when nothing has been paid on it (void the payments first).</p>
                <input class="input" name="reason" required minlength="3" placeholder="Reason (e.g. entered twice)">
                <button class="btn-danger w-full">Void invoice</button>
            </form>
        <?php endif; ?>
    </div>
</div>
