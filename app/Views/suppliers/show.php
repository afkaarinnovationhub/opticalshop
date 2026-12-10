<?php
use App\Core\Auth;
use App\Models\Purchase;

$s = $supplier;
$paidTotal = array_sum(array_map(fn ($p) => $p['status'] === 'active' ? (float) $p['amount'] : 0, $payments));
$newVoucher = (int) input('voucher', 0);
?>
<div class="mb-5 flex flex-wrap items-start justify-between gap-4">
    <div>
        <a href="<?= url('/suppliers') ?>" class="text-sm text-slate-500 hover:text-slate-700">&larr; Suppliers</a>
        <h1 class="page-title"><?= e($s['name']) ?> <?= $s['active'] ? '' : '<span class="badge-gray align-middle">Inactive</span>' ?></h1>
        <p class="text-sm text-slate-500"><?= e(implode(' · ', array_filter([$s['contact_person'], $s['phone'], $s['phone2'], $s['email'], $s['address']]))) ?></p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="<?= url('/stock/in', ['supplier' => (int) $s['id']]) ?>" class="btn-primary">+ Receive goods (new invoice)</a>
        <a href="<?= url('/suppliers/' . (int) $s['id'] . '/edit') ?>" data-modal class="btn-light">Edit</a>
    </div>
</div>

<?php if ($newVoucher): ?>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
        <span>Payment saved.</span>
        <a class="btn-primary btn-sm" target="_blank" href="<?= url('/supplier-payments/' . $newVoucher . '/print') ?>">Print payment voucher</a>
    </div>
<?php endif; ?>

<div class="mb-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="card card-body"><div class="text-xs text-slate-500">Total bought</div><div class="mt-1 text-xl font-semibold"><?= money($s['purchased']) ?></div>
        <div class="text-xs text-slate-400"><?= $s['last_purchase'] ? 'Last: ' . e(format_date($s['last_purchase'])) : 'No invoices yet' ?></div></div>
    <div class="card card-body"><div class="text-xs text-slate-500">Paid to supplier</div><div class="mt-1 text-xl font-semibold text-emerald-600"><?= money($paidTotal) ?></div>
        <div class="text-xs text-slate-400"><?= count(array_filter($payments, fn ($p) => $p['status'] === 'active')) ?> payment(s)</div></div>
    <div class="card card-body"><div class="text-xs text-slate-500">We still owe</div><div class="mt-1 text-xl font-semibold <?= $s['owed'] > 0 ? 'text-red-600' : 'text-emerald-600' ?>"><?= money($s['owed']) ?></div>
        <div class="text-xs text-slate-400"><?= count(array_filter($purchases, fn ($p) => in_array($p['status'], ['unpaid', 'partial'], true))) ?> open invoice(s)</div></div>
    <div class="card card-body"><div class="text-xs text-slate-500">Overdue</div><div class="mt-1 text-xl font-semibold <?= $s['overdue'] > 0 ? 'text-amber-600' : 'text-slate-400' ?>"><?= money($s['overdue']) ?></div>
        <div class="text-xs text-slate-400">Past due date</div></div>
</div>

<div class="grid gap-5 xl:grid-cols-3">
    <!-- Pay / old debt -->
    <div class="space-y-5">
        <div class="card">
            <div class="border-b border-slate-200 px-5 py-3"><h2 class="font-semibold text-slate-800">Pay supplier</h2></div>
            <?php if ($s['owed'] <= 0): ?>
                <p class="px-5 py-6 text-center text-sm text-slate-400">Nothing is owed to this supplier. 👍</p>
            <?php elseif (!Auth::branchId()): ?>
                <p class="px-5 py-4 text-sm text-amber-700">Choose a branch in the top bar to record a payment.</p>
            <?php else: ?>
                <form method="post" action="<?= url('/suppliers/' . (int) $s['id'] . '/pay') ?>" class="space-y-3 p-5" data-enter-next
                      data-confirm="Record this payment to <?= e($s['name']) ?>?">
                    <?= csrf_field() ?>
                    <div><label class="label" for="amount">Amount ($)</label>
                        <input class="input text-right text-lg" id="amount" name="amount" type="number" min="0.01" step="0.01" max="<?= e($s['owed']) ?>" value="<?= e($s['owed']) ?>" required></div>
                    <div><label class="label" for="method_id">Paid with</label>
                        <select class="input" id="method_id" name="method_id">
                            <?php foreach ($methods as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?>
                        </select></div>
                    <div><label class="label" for="reference">Reference</label>
                        <input class="input" id="reference" name="reference" maxlength="100" placeholder="EVC / bank transfer number"></div>
                    <div><label class="label" for="notes">Note</label>
                        <input class="input" id="notes" name="notes" maxlength="255" placeholder="optional"></div>
                    <p class="text-xs text-slate-500">The oldest unpaid invoices are paid first. To pay one specific invoice, open it from the list.</p>
                    <button class="btn-primary w-full">Record payment</button>
                </form>
            <?php endif; ?>
        </div>

        <details class="card">
            <summary class="cursor-pointer px-5 py-3 text-sm font-semibold text-slate-700">+ Add old debt (owed before this system)</summary>
            <?php if (Auth::branchId()): ?>
                <form method="post" action="<?= url('/suppliers/' . (int) $s['id'] . '/opening') ?>" class="space-y-3 border-t border-slate-200 p-5" data-confirm="Add this old debt to <?= e($s['name']) ?>?">
                    <?= csrf_field() ?>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label">Amount ($)</label><input class="input" name="amount" type="number" min="0.01" step="0.01" required></div>
                        <div><label class="label">Date</label><input class="input" name="date" type="date" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>"></div>
                    </div>
                    <input class="input" name="notes" maxlength="255" placeholder="Note, e.g. balance from old ledger book">
                    <button class="btn-light w-full">Add old debt</button>
                </form>
            <?php else: ?><p class="border-t border-slate-200 px-5 py-3 text-sm text-amber-700">Choose a branch in the top bar first.</p><?php endif; ?>
        </details>

        <?php if ($s['notes']): ?><div class="card card-body whitespace-pre-line text-sm text-slate-600"><span class="text-slate-500">Notes:</span> <?= e($s['notes']) ?></div><?php endif; ?>
    </div>

    <!-- History -->
    <div class="xl:col-span-2" x-data="{ tab: '<?= $newVoucher ? 'pay' : 'inv' ?>' }">
        <div class="mb-4 flex gap-1 border-b border-slate-200">
            <?php foreach (['inv' => ['Invoices', count($purchases)], 'pay' => ['Payments', count($payments)]] as $k => [$l, $n]): ?>
                <button type="button" @click="tab = '<?= $k ?>'" class="-mb-px border-b-2 px-4 py-2.5 text-sm font-medium"
                        :class="tab === '<?= $k ?>' ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-500 hover:text-slate-800'">
                    <?= $l ?> <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600"><?= $n ?></span></button>
            <?php endforeach; ?>
        </div>

        <div x-show="tab === 'inv'" class="card overflow-x-auto">
            <?php if (!$purchases): ?><p class="px-5 py-10 text-center text-sm text-slate-400">No invoices yet. Use “Receive goods”.</p><?php else: ?>
            <table class="table">
                <thead><tr><th>Invoice</th><th>Date</th><th>Due</th><th class="text-right">Total</th><th class="text-right">Paid</th><th class="text-right">Owed</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($purchases as $p): ?>
                    <tr class="cursor-pointer <?= $p['status'] === 'void' ? 'opacity-50' : '' ?>" onclick="location.href='<?= url('/purchases/' . (int) $p['id']) ?>'">
                        <td><a class="font-mono text-xs font-semibold hover:text-brand-600" href="<?= url('/purchases/' . (int) $p['id']) ?>"><?= e($p['purchase_no']) ?></a>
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
                            <a class="btn-light btn-sm" target="_blank" href="<?= url('/supplier-payments/' . (int) $p['id'] . '/print') ?>">Voucher</a>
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
