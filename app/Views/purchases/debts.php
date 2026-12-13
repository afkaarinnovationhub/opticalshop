<?php
/** Supplier debts: one row per company with what we still owe. Click a row for its statement. */
?>
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="page-title">Supplier debts</h1>
        <p class="mt-1 text-sm text-slate-500">What you owe each company. Click a company to see its statement, invoices and payment vouchers.</p>
    </div>
    <a href="<?= url('/stock/in') ?>" class="btn-light">Receive goods</a>
</div>

<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <div class="card card-body">
        <div class="text-sm text-slate-500">Total owed</div>
        <div class="mt-1 text-2xl font-semibold tabular-nums <?= $totals['owed'] > 0 ? 'text-red-600' : 'text-slate-900' ?>"><?= money($totals['owed']) ?></div>
        <div class="mt-1 text-xs text-slate-400"><?= (int) $counts['owing'] ?> supplier(s) with a balance</div>
    </div>
    <div class="card card-body">
        <div class="text-sm text-slate-500">Overdue</div>
        <div class="mt-1 text-2xl font-semibold tabular-nums <?= $totals['overdue'] > 0 ? 'text-amber-600' : 'text-slate-900' ?>"><?= money($totals['overdue']) ?></div>
        <div class="mt-1 text-xs text-slate-400">past the due date</div>
    </div>
    <div class="card card-body">
        <div class="text-sm text-slate-500">Paid to suppliers</div>
        <div class="mt-1 text-2xl font-semibold tabular-nums text-slate-900"><?= money($totals['paid']) ?></div>
        <div class="mt-1 text-xs text-slate-400">all time</div>
    </div>
</div>

<div class="card overflow-hidden">
    <form method="get" action="<?= url('/purchases') ?>" class="flex flex-wrap items-center gap-3 border-b border-slate-200 p-4">
        <div class="inline-flex rounded-lg bg-slate-100 p-1">
            <?php foreach (['owing' => 'Owing', 'all' => 'All'] as $k => $l): ?>
                <a href="<?= url('/purchases', array_filter(['show' => $k === 'all' ? 'all' : null, 'q' => $q ?: null])) ?>"
                   class="rounded-md px-3 py-1.5 text-sm font-medium <?= $show === $k ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-900' ?>">
                    <?= $l ?> <span class="ml-1 text-xs text-slate-400"><?= (int) $counts[$k] ?></span></a>
            <?php endforeach; ?>
        </div>
        <?php if ($show === 'all'): ?><input type="hidden" name="show" value="all"><?php endif; ?>
        <div class="relative min-w-[14rem] flex-1">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
            <input class="input pl-9" name="q" value="<?= e($q) ?>" placeholder="Search company, phone or contact…">
        </div>
        <button class="btn-primary">Search</button>
    </form>

    <?php if (!$rows): ?>
        <div class="px-6 py-14 text-center">
            <p class="font-medium text-slate-900"><?= $show === 'owing' ? 'You owe no supplier anything' : 'No supplier invoices yet' ?></p>
            <p class="mt-1 text-sm text-slate-500"><?= $show === 'owing' ? 'All supplier invoices are paid.' : 'Use “Receive goods” and choose a supplier to record an invoice.' ?></p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                <tr>
                    <th>Supplier</th>
                    <th>Contact &amp; phone</th>
                    <th class="!text-center">Invoices</th>
                    <th class="!text-right">Total billed</th>
                    <th class="!text-right">Total paid</th>
                    <th class="!text-right">Balance due</th>
                    <th>Status</th>
                    <th class="!text-right">Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $s):
                    $owed = (float) $s['owed'];
                    $overdue = (float) $s['overdue']; ?>
                    <tr class="cursor-pointer" onclick="if(!event.target.closest('a'))Modal.open('<?= url('/suppliers/' . (int) $s['id'] . '/statement') ?>')">
                        <td>
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-semibold text-slate-700"><?= e(mb_strtoupper(mb_substr($s['name'], 0, 1))) ?></span>
                                <div class="min-w-0">
                                    <div class="truncate font-medium text-slate-900"><?= e($s['name']) ?></div>
                                    <div class="text-xs text-slate-500"><?= $s['last_purchase'] ? 'Last invoice ' . e(format_date($s['last_purchase'])) : '' ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="text-slate-800"><?= e($s['contact_person'] ?: '—') ?></div>
                            <div class="text-xs text-slate-500"><?= e($s['phone'] ?? '') ?></div>
                        </td>
                        <td class="text-center"><span class="inline-flex min-w-[2rem] justify-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700"><?= (int) $s['invoices'] ?></span></td>
                        <td class="text-right tabular-nums"><?= money($s['purchased']) ?></td>
                        <td class="text-right tabular-nums text-slate-500"><?= money($s['paid']) ?></td>
                        <td class="text-right font-semibold tabular-nums <?= $owed > 0 ? 'text-red-600' : 'text-slate-400' ?>"><?= money($owed) ?></td>
                        <td>
                            <?php if ($owed <= 0): ?><span class="badge-green">Settled</span>
                            <?php elseif ($overdue > 0): ?><span class="badge-yellow">Overdue</span>
                            <?php else: ?><span class="badge-red">Outstanding</span><?php endif; ?>
                        </td>
                        <td class="text-right">
                            <?php if ($owed > 0): ?>
                                <a href="<?= url('/suppliers/' . (int) $s['id'] . '/pay') ?>" data-modal class="btn-primary btn-sm whitespace-nowrap">Pay <?= money($owed) ?></a>
                            <?php else: ?>
                                <a href="<?= url('/suppliers/' . (int) $s['id'] . '/statement') ?>" data-modal class="btn-light btn-sm">Statement</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
