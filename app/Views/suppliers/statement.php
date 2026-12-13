<?php
/** Popup: supplier account statement. Expects $s (supplier with totals) and $lines (newest first, with running balance). */
$owed = (float) $s['owed'];
$back = url('/suppliers/' . (int) $s['id'] . '/statement');
?>
<div class="mb-6 flex flex-wrap items-start justify-between gap-4" data-modal-size="xl">
    <div data-modal-head>
        <a href="<?= url('/purchases') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Supplier debts</a>
        <h1 class="page-title"><?= e($s['name']) ?> — Statement</h1>
        <p class="text-sm text-slate-500" data-modal-sub>Invoices and payments with the running balance owed.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <?php if ($owed > 0): ?>
            <a href="<?= url('/suppliers/' . (int) $s['id'] . '/pay') ?>" data-modal class="btn-primary">Pay <?= money($owed) ?></a>
        <?php endif; ?>
        <a href="<?= url('/suppliers/' . (int) $s['id'] . '/statement/print') ?>" data-doc data-back="<?= e($back) ?>" data-title="<?= e($s['name']) ?> · Statement" class="btn-light">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a1 1 0 01-1-1v-6a2 2 0 012-2h14a2 2 0 012 2v6a1 1 0 01-1 1h-2M7 14h10v7H7z"/></svg>
            Print statement</a>
    </div>
</div>

<div class="mb-6 rounded-xl border border-slate-200 bg-white p-5">
    <div class="flex flex-wrap items-start justify-between gap-5">
        <div class="min-w-0">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Supplier account</div>
            <div class="mt-1 text-lg font-semibold text-slate-900"><?= e($s['name']) ?></div>
            <dl class="mt-2 space-y-0.5 text-sm text-slate-600">
                <?php if ($s['contact_person']): ?><div><span class="text-slate-400">Contact:</span> <?= e($s['contact_person']) ?></div><?php endif; ?>
                <?php if ($s['phone']): ?><div><span class="text-slate-400">Phone:</span> <?= e(implode(' / ', array_filter([$s['phone'], $s['phone2']]))) ?></div><?php endif; ?>
                <?php if ($s['address']): ?><div><span class="text-slate-400">Address:</span> <?= e($s['address']) ?></div><?php endif; ?>
            </dl>
        </div>
        <div class="grid grid-cols-3 gap-3">
            <div class="rounded-lg border border-slate-200 px-4 py-3 text-right">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total billed</div>
                <div class="mt-1 font-semibold tabular-nums text-slate-900"><?= money($s['purchased']) ?></div>
            </div>
            <div class="rounded-lg border border-slate-200 px-4 py-3 text-right">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total paid</div>
                <div class="mt-1 font-semibold tabular-nums text-emerald-700"><?= money($s['paid']) ?></div>
            </div>
            <div class="rounded-lg border px-4 py-3 text-right <?= $owed > 0 ? 'border-red-200 bg-red-50' : 'border-slate-200' ?>">
                <div class="text-[11px] font-semibold uppercase tracking-wider <?= $owed > 0 ? 'text-red-700' : 'text-slate-500' ?>">Balance due</div>
                <div class="mt-1 font-semibold tabular-nums <?= $owed > 0 ? 'text-red-700' : 'text-slate-900' ?>"><?= money($owed) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
    <?php if (!$lines): ?>
        <p class="px-5 py-12 text-center text-sm text-slate-500">No invoices or payments yet.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
            <tr>
                <th>Date</th>
                <th>Transaction</th>
                <th>Number / ref</th>
                <th class="!text-right">Amount</th>
                <th class="!text-right">Balance</th>
                <th class="w-px"></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($lines as $l):
                $isInv = $l['kind'] === 'invoice';
                $doc = $isInv ? url('/purchases/' . (int) $l['id'] . '/print') : url('/supplier-payments/' . (int) $l['id'] . '/print');
                $label = $isInv ? ($l['sub'] === 'opening' ? 'Old debt' : 'Purchase invoice') : 'Payment';
                $docTitle = ($isInv ? 'Purchase invoice · ' : 'Payment voucher · ') . $l['number']; ?>
                <tr class="cursor-pointer" onclick="if(!event.target.closest('a'))this.querySelector('a[data-doc]').click()">
                    <td class="whitespace-nowrap text-slate-600"><?= e(format_date($l['day'])) ?></td>
                    <td>
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg <?= $isInv ? 'bg-slate-100 text-slate-700' : 'bg-emerald-50 text-emerald-700' ?>">
                                <?php if ($isInv): ?>
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6M7 3h7l5 5v12a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1z"/></svg>
                                <?php else: ?>
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                <?php endif; ?>
                            </span>
                            <div>
                                <div class="font-medium text-slate-900"><?= e($label) ?></div>
                                <div class="text-xs text-slate-500"><?= $isInv ? ($l['status'] === 'paid' ? 'Paid' : 'Open ' . money($l['open_balance'])) : e($l['sub']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <a href="<?= $doc ?>" data-doc data-back="<?= e($back) ?>" data-title="<?= e($docTitle) ?>" class="font-mono text-[13px] font-medium text-slate-900 hover:underline"><?= e($l['number']) ?></a>
                        <?php if ($l['ref']): ?><div class="text-xs text-slate-400"><?= $isInv ? 'Their no: ' : 'Ref: ' ?><?= e($l['ref']) ?></div><?php endif; ?>
                    </td>
                    <td class="text-right font-medium tabular-nums <?= $isInv ? 'text-slate-900' : 'text-emerald-700' ?>"><?= $isInv ? money($l['amount']) : '−' . money($l['amount']) ?></td>
                    <td class="text-right font-semibold tabular-nums text-slate-900"><?= money($l['running']) ?></td>
                    <td class="text-right">
                        <?php if (!$isInv || $l['status'] === 'unpaid'): ?>
                            <a href="<?= url(($isInv ? '/purchases/' : '/supplier-payments/') . (int) $l['id'] . '/void') ?>" class="btn-light btn-sm whitespace-nowrap text-red-600" title="<?= $isInv ? 'Cancel this invoice (goods go back out of stock)' : 'Cancel this payment (the amount is owed again)' ?>">Void</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
