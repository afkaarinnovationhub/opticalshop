<?php
use App\Core\Auth;
use App\Models\Purchase;

$s = $supplier;
$paidTotal = array_sum(array_map(fn ($p) => $p['status'] === 'active' ? (float) $p['amount'] : 0, $payments));
$newVoucher = (int) input('voucher', 0);
?>
<div class="mb-5 flex flex-wrap items-start justify-between gap-4">
    <div data-modal-head>
        <a href="<?= url('/suppliers') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Suppliers</a>
        <h1 class="page-title"><?= e($s['name']) ?> <?= $s['active'] ? '' : '<span class="badge-gray align-middle">Inactive</span>' ?></h1>
        <p class="text-sm text-slate-500" data-modal-sub><?= e(implode(' · ', array_filter([$s['contact_person'], $s['phone'], $s['phone2'], $s['email'], $s['address']]))) ?></p>
    </div>
    <div class="flex flex-wrap gap-2">
        <?php if ($s['owed'] > 0): ?>
            <a href="<?= url('/suppliers/' . (int) $s['id'] . '/pay') ?>" data-modal class="btn-primary">Pay supplier</a>
        <?php endif; ?>
        <a href="<?= url('/stock/in', ['supplier' => (int) $s['id']]) ?>" class="btn-light">Receive goods</a>
        <a href="<?= url('/suppliers/' . (int) $s['id'] . '/opening') ?>" data-modal class="btn-light">+ Old debt</a>
        <a href="<?= url('/suppliers/' . (int) $s['id'] . '/edit') ?>" data-modal class="btn-light">Edit</a>
    </div>
</div>

<?php if ($newVoucher): ?>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
        <span>Payment saved.</span>
        <a class="btn-primary btn-sm" data-doc data-title="Payment voucher" href="<?= url('/supplier-payments/' . $newVoucher . '/print') ?>">Print payment voucher</a>
    </div>
<?php endif; ?>

<div class="mb-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-modal-size="xl">
    <div class="card card-body"><div class="text-xs text-slate-500">Total bought</div><div class="mt-1 text-xl font-semibold"><?= money($s['purchased']) ?></div>
        <div class="text-xs text-slate-400"><?= $s['last_purchase'] ? 'Last: ' . e(format_date($s['last_purchase'])) : 'No invoices yet' ?></div></div>
    <div class="card card-body"><div class="text-xs text-slate-500">Paid to supplier</div><div class="mt-1 text-xl font-semibold text-emerald-600"><?= money($paidTotal) ?></div>
        <div class="text-xs text-slate-400"><?= count(array_filter($payments, fn ($p) => $p['status'] === 'active')) ?> payment(s)</div></div>
    <div class="card card-body"><div class="text-xs text-slate-500">We still owe</div><div class="mt-1 text-xl font-semibold <?= $s['owed'] > 0 ? 'text-red-600' : 'text-emerald-600' ?>"><?= money($s['owed']) ?></div>
        <div class="text-xs text-slate-400"><?= count(array_filter($purchases, fn ($p) => in_array($p['status'], ['unpaid', 'partial'], true))) ?> open invoice(s)</div></div>
    <div class="card card-body"><div class="text-xs text-slate-500">Overdue</div><div class="mt-1 text-xl font-semibold <?= $s['overdue'] > 0 ? 'text-amber-600' : 'text-slate-400' ?>"><?= money($s['overdue']) ?></div>
        <div class="text-xs text-slate-400">Past due date</div></div>
</div>

<?php if ($s['notes']): ?><div class="mb-5 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm whitespace-pre-line text-slate-600"><span class="text-slate-500">Notes:</span> <?= e($s['notes']) ?></div><?php endif; ?>

<div>
    <!-- History -->
    <div x-data="{ tab: '<?= $newVoucher ? 'pay' : 'inv' ?>' }">
        <div class="mb-4 flex gap-1 border-b border-slate-200">
            <?php foreach (['inv' => ['Invoices', count($purchases)], 'pay' => ['Payments', count($payments)]] as $k => [$l, $n]): ?>
                <button type="button" @click="tab = '<?= $k ?>'" class="-mb-px border-b-2 px-4 py-2.5 text-sm font-medium"
                        :class="tab === '<?= $k ?>' ? 'border-slate-900 text-slate-900' : 'border-transparent text-slate-500 hover:text-slate-800'">
                    <?= $l ?> <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600"><?= $n ?></span></button>
            <?php endforeach; ?>
        </div>

        <div x-show="tab === 'inv'" class="card overflow-x-auto">
            <?php if (!$purchases): ?><p class="px-5 py-10 text-center text-sm text-slate-400">No invoices yet. Use “Receive goods”.</p><?php else: ?>
            <table class="table">
                <thead><tr><th>Invoice</th><th>Date</th><th>Due</th><th class="text-right">Total</th><th class="text-right">Paid</th><th class="text-right">Owed</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($purchases as $p): ?>
                    <tr class="cursor-pointer <?= $p['status'] === 'void' ? 'opacity-50' : '' ?>" onclick="if(!event.target.closest('a'))this.querySelector('a').click()">
                        <td><a class="font-mono text-xs font-semibold hover:underline" href="<?= url('/purchases/' . (int) $p['id']) ?>"><?= e($p['purchase_no']) ?></a>
                            <div class="text-xs text-slate-400"><?= $p['type'] === 'opening' ? 'Old debt' : ($p['supplier_invoice_no'] ? 'Their no: ' . e($p['supplier_invoice_no']) : '') ?></div></td>
                        <td class="text-sm"><?= e(format_date($p['invoice_date'])) ?></td>
                        <td class="text-sm <?= $p['overdue'] ? 'font-semibold text-red-600' : '' ?>"><?= e(format_date($p['due_date'])) ?></td>
                        <td class="text-right tabular-nums"><?= money($p['total']) ?></td>
                        <td class="text-right tabular-nums"><?= money($p['paid']) ?></td>
                        <td class="text-right font-medium tabular-nums <?= $p['balance'] > 0 ? 'text-red-600' : '' ?>"><?= money($p['balance']) ?></td>
                        <td><span class="<?= Purchase::BADGES[$p['status']] ?>"><?= Purchase::STATUSES[$p['status']] ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <div x-show="tab === 'pay'" x-cloak class="card overflow-x-auto">
            <?php if (!$payments): ?><p class="px-5 py-10 text-center text-sm text-slate-400">No payments yet.</p><?php else: ?>
            <table class="table">
                <thead><tr><th>Voucher</th><th>Date</th><th>Method</th><th>Paid invoices</th><th class="text-right">Amount</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($payments as $p): ?>
                    <tr class="<?= $p['status'] === 'void' ? 'opacity-50' : '' ?> <?= (int) $p['id'] === $newVoucher ? 'bg-emerald-50' : '' ?>">
                        <td class="font-mono text-xs font-semibold"><?= e($p['voucher_no']) ?><?= $p['status'] === 'void' ? ' <span class="badge-gray">Void</span>' : '' ?></td>
                        <td class="text-sm"><?= e(format_datetime($p['created_at'])) ?><div class="text-xs text-slate-400"><?= e($p['paid_by_name'] ?? '') ?></div></td>
                        <td class="text-sm"><?= e($p['method_name']) ?><?= $p['reference'] ? '<div class="text-xs text-slate-400">' . e($p['reference']) . '</div>' : '' ?></td>
                        <td class="font-mono text-xs text-slate-500"><?= e($p['invoices']) ?></td>
                        <td class="text-right font-semibold tabular-nums"><?= money($p['amount']) ?></td>
                        <td class="whitespace-nowrap text-right">
                            <a class="btn-light btn-sm" data-doc data-title="Payment voucher · <?= e($p['voucher_no']) ?>" href="<?= url('/supplier-payments/' . (int) $p['id'] . '/print') ?>">Voucher</a>
                            <?php if ($p['status'] === 'active'): ?>
                                <details class="relative inline-block text-left">
                                    <summary class="btn-light btn-sm cursor-pointer list-none text-red-600">Void</summary>
                                    <form method="post" action="<?= url('/supplier-payments/' . (int) $p['id'] . '/void') ?>" class="absolute right-0 z-10 mt-1 w-64 space-y-2 rounded-lg border border-slate-200 bg-white p-3 shadow-lg"
                                          data-confirm="Void payment <?= e($p['voucher_no']) ?>? The amount will be owed again.">
                                        <?= csrf_field() ?>
                                        <input class="input !py-1.5 text-sm" name="reason" required minlength="3" placeholder="Reason">
                                        <button class="btn-danger btn-sm w-full">Void payment</button>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>
