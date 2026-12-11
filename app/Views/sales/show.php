<?php
use App\Core\Auth;
use App\Models\Sale;
$s = $sale;
$isVoid = $s['status'] === 'void';
?>
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div>
        <a href="<?= url('/sales') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Sales</a>
        <h1 class="page-title mt-1 flex items-center gap-3"><span class="font-mono"><?= e($s['invoice_no']) ?></span> <span class="<?= Sale::BADGES[$s['status']] ?>"><?= Sale::STATUSES[$s['status']] ?></span></h1>
        <p class="text-sm text-slate-500"><?= e(format_datetime($s['created_at'])) ?> · <?= e($s['branch_name']) ?> · Cashier: <?= e($s['cashier_name'] ?? '—') ?></p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="<?= url('/sales/' . (int) $s['id'] . '/receipt') ?>" target="_blank" data-receipt="<?= (int) $s['id'] ?>" data-title="Receipt · <?= e($s['invoice_no']) ?>" class="btn-primary">Print receipt (80mm)</a>
        <a href="<?= url('/sales/' . (int) $s['id'] . '/receipt', ['format' => 'a4']) ?>" target="_blank" data-receipt="<?= (int) $s['id'] ?>" data-format="a4" data-title="Invoice · <?= e($s['invoice_no']) ?>" class="btn-light">A4 invoice</a>
    </div>
</div>

<?php if ($isVoid): ?>
    <div class="mb-4 rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-700">
        <b>Voided</b> <?= e(format_datetime($s['voided_at'])) ?> by <?= e($s['voided_by_name'] ?? '—') ?> — <?= e($s['void_reason']) ?>.
        Stock was returned<?= (float) $s['paid'] > 0 ? '; ' . money($s['paid']) . ' was to be refunded to the customer' : '' ?>.
    </div>
<?php endif; ?>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <div class="card overflow-x-auto">
            <table class="table">
                <thead><tr><th>Item</th><th class="text-right">Qty</th><th class="text-right">Price</th><th class="text-right">Discount</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td><?= $it['product_id'] ? '<a class="font-medium text-slate-800 hover:text-brand-600" href="' . url('/products/' . (int) $it['product_id']) . '">' . e($it['item_name']) . '</a>' : '<span class="font-medium">' . e($it['item_name']) . '</span>' ?>
                            <?php if ($it['sku']): ?><div class="font-mono text-xs text-slate-400"><?= e($it['sku']) ?></div><?php endif; ?></td>
                        <td class="text-right tabular-nums"><?= (int) $it['quantity'] ?></td>
                        <td class="text-right tabular-nums"><?= money($it['unit_price']) ?></td>
                        <td class="text-right tabular-nums text-slate-500"><?= (float) $it['discount'] > 0 ? '−' . money($it['discount']) : '' ?></td>
                        <td class="text-right font-medium tabular-nums"><?= money($it['line_total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot class="text-sm">
                    <tr><td colspan="4" class="px-4 py-1.5 text-right text-slate-500">Subtotal</td><td class="px-4 py-1.5 text-right tabular-nums"><?= money($s['subtotal']) ?></td></tr>
                    <?php if ((float) $s['discount'] > 0): ?><tr><td colspan="4" class="px-4 py-1.5 text-right text-slate-500">Invoice discount</td><td class="px-4 py-1.5 text-right tabular-nums">−<?= money($s['discount']) ?></td></tr><?php endif; ?>
                    <tr class="text-base font-semibold"><td colspan="4" class="px-4 py-2 text-right">Total</td><td class="px-4 py-2 text-right tabular-nums"><?= money($s['total']) ?></td></tr>
                </tfoot>
            </table>
        </div>

        <div class="card">
            <div class="border-b border-slate-200 px-5 py-3"><h2 class="font-semibold text-slate-800">Payments</h2></div>
            <?php if (!$payments): ?><p class="px-5 py-4 text-sm text-slate-400">No payments yet.</p><?php endif; ?>
            <?php if ($payments): ?>
                <table class="table">
                    <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th>Received by</th><th class="text-right">Amount</th></tr></thead>
                    <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td class="text-xs text-slate-500"><?= e(format_datetime($p['created_at'])) ?><?= (int) $p['branch_id'] !== (int) $s['branch_id'] ? '<br>' . e($p['branch_name']) : '' ?></td>
                            <td><?= e($p['method_name']) ?></td>
                            <td class="text-xs"><?= e($p['reference']) ?></td>
                            <td class="text-xs"><?= e($p['received_by_name'] ?? '—') ?></td>
                            <td class="text-right font-medium tabular-nums"><?= money($p['amount']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <?php if (!$isVoid && (float) $s['balance'] > 0 && can('payments.receive')): ?>
                <div class="border-t border-slate-200 bg-slate-50 px-5 py-4 rounded-b-xl">
                    <div class="mb-2 text-sm font-semibold text-slate-800">Receive payment</div>
                    <?php if (Auth::branchId() === (int) $s['branch_id']): include BASE_DIR . '/app/Views/payments/_form.php'; else: ?>
                        <p class="text-sm text-amber-700">This balance can only be collected at <b><?= e($s['branch_name']) ?></b><?= Auth::isAdmin() ? ' (switch branch in the top bar)' : '' ?>.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="space-y-6">
        <div class="card card-body">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Total</dt><dd class="font-semibold tabular-nums"><?= money($s['total']) ?></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Paid</dt><dd class="tabular-nums text-emerald-600"><?= money($s['paid']) ?></dd></div>
                <div class="flex justify-between border-t border-slate-200 pt-2 text-lg"><dt>Balance</dt><dd class="font-semibold tabular-nums <?= (float) $s['balance'] > 0 && !$isVoid ? 'text-red-600' : '' ?>"><?= money($s['balance']) ?></dd></div>
            </dl>
        </div>
        <div class="card card-body text-sm">
            <div class="text-slate-500">Customer</div>
            <?php if ($s['customer_id']): ?>
                <a class="font-semibold text-slate-800 hover:text-brand-600" href="<?= customer_url((int) $s['customer_id']) ?>"><?= e($s['customer_name']) ?></a>
                <div class="text-xs text-slate-500"><?= e($s['customer_code']) ?> · <?= e($s['customer_phone']) ?></div>
            <?php else: ?>
                <div class="font-medium">Walk-in customer</div>
            <?php endif; ?>
            <?php if ($s['exam_id']): ?>
                <a class="mt-3 inline-block text-brand-600 hover:underline" href="<?= url('/exams/' . (int) $s['exam_id']) ?>">View attached prescription &rarr;</a>
            <?php endif; ?>
            <?php if ($s['notes']): ?><p class="mt-3 whitespace-pre-line rounded bg-slate-50 p-2 text-slate-600"><?= e($s['notes']) ?></p><?php endif; ?>
        </div>

        <div class="card card-body text-sm">
            <div class="mb-2 flex items-center justify-between">
                <span class="font-semibold text-slate-800">Job orders</span>
                <?php if (!$isVoid && $s['customer_id'] && can('joborders.update') && (Auth::isAdmin() || Auth::branchId() === (int) $s['branch_id'])): ?>
                    <a class="text-xs text-brand-600 hover:underline" href="<?= url('/sales/' . (int) $s['id'] . '/job') ?>">+ Create job order</a>
                <?php endif; ?>
            </div>
            <?php if (!$jobs): ?><p class="text-slate-400">None.</p><?php endif; ?>
            <?php foreach ($jobs as $j): ?>
                <a class="flex items-center justify-between py-1 hover:text-brand-600" href="<?= url('/job-orders/' . (int) $j['id']) ?>">
                    <span class="font-mono text-xs"><?= e($j['job_no']) ?></span>
                    <span class="<?= App\Services\JobOrderService::BADGES[$j['status']] ?>"><?= e(App\Services\JobOrderService::STATUSES[$j['status']]) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (!$isVoid && can('sales.void')): ?>
            <form method="post" action="<?= url('/sales/' . (int) $s['id'] . '/void') ?>" class="card card-body space-y-2 border-red-200"
                  data-confirm="Void invoice <?= e($s['invoice_no']) ?>? Stock will be returned<?= (float) $s['paid'] > 0 ? ' and ' . e(money($s['paid'])) . ' must be refunded to the customer' : '' ?>. This cannot be undone.">
                <?= csrf_field() ?>
                <div class="text-sm font-semibold text-red-700">Void this sale</div>
                <input class="input" name="reason" required minlength="3" maxlength="255" placeholder="Reason (required)">
                <button class="btn-danger w-full">Void sale</button>
            </form>
        <?php endif; ?>
    </div>
</div>
