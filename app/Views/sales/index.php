<?php
use App\Core\Auth;
use App\Models\Sale;
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Sales</h1>
        <p class="text-sm text-slate-500"><?= Auth::branchId() ? 'This branch' : 'All branches' ?><?= $f['from'] ? ' · ' . e(format_date($f['from'])) . ($f['to'] !== $f['from'] ? ' – ' . e(format_date($f['to'])) : '') : ' · all dates' ?></p>
    </div>
    <?php if (can('pos.use') && Auth::branchId()): ?><a href="<?= url('/pos') ?>" class="btn-primary">+ New sale</a><?php endif; ?>
</div>

<form method="get" action="<?= url('/sales') ?>" class="card card-body mb-4 flex flex-wrap items-end gap-3">
    <div class="min-w-[12rem] flex-1">
        <label class="label" for="q">Search</label>
        <input class="input" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Invoice no, customer name or phone">
    </div>
    <div>
        <label class="label" for="status">Status</label>
        <select class="input" id="status" name="status">
            <option value="">All</option>
            <?php foreach (Sale::STATUSES as $k => $label): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
        </select>
    </div>
    <div><label class="label" for="from">From</label><input class="input" type="date" id="from" name="from" value="<?= e($f['from']) ?>"></div>
    <div><label class="label" for="to">To</label><input class="input" type="date" id="to" name="to" value="<?= e($f['to']) ?>"></div>
    <button class="btn-light">Filter</button>
    <a class="btn-light" href="<?= url('/sales', ['all_dates' => 1, 'status' => $f['status'], 'q' => $f['q']]) ?>">All dates</a>
</form>

<div class="mb-4 grid gap-4 sm:grid-cols-4">
    <div class="card card-body"><div class="text-xs text-slate-500">Invoices</div><div class="text-xl font-semibold"><?= (int) $totals['n'] ?></div></div>
    <div class="card card-body"><div class="text-xs text-slate-500">Total sales</div><div class="text-xl font-semibold"><?= money($totals['total']) ?></div></div>
    <div class="card card-body"><div class="text-xs text-slate-500">Paid on these invoices</div><div class="text-xl font-semibold text-emerald-600"><?= money($totals['paid']) ?></div></div>
    <div class="card card-body"><div class="text-xs text-slate-500">Balance outstanding</div><div class="text-xl font-semibold <?= $totals['balance'] > 0 ? 'text-red-600' : '' ?>"><?= money($totals['balance']) ?></div></div>
</div>

<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th class="text-right">Total</th><th class="text-right">Paid</th><th class="text-right">Balance</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php if (!$sales): ?><tr><td colspan="8" class="py-10 text-center text-slate-400">No sales found.</td></tr><?php endif; ?>
        <?php foreach ($sales as $s): ?>
            <tr class="<?= $s['status'] === 'void' ? 'opacity-50' : '' ?>">
                <td><a class="font-mono text-xs font-semibold text-slate-800 hover:text-brand-600" href="<?= url('/sales/' . (int) $s['id']) ?>"><?= e($s['invoice_no']) ?></a></td>
                <td class="whitespace-nowrap text-xs text-slate-500"><?= e(format_datetime($s['created_at'])) ?><?= Auth::branchId() ? '' : '<br>' . e($s['branch_name']) ?></td>
                <td><?= $s['customer_id'] ? e($s['customer_name']) . '<div class="text-xs text-slate-400">' . e($s['customer_phone']) . '</div>' : '<span class="text-slate-400">Walk-in</span>' ?></td>
                <td class="text-right tabular-nums"><?= money($s['total']) ?></td>
                <td class="text-right tabular-nums"><?= money($s['paid']) ?></td>
                <td class="text-right font-medium tabular-nums <?= $s['balance'] > 0 && $s['status'] !== 'void' ? 'text-red-600' : '' ?>"><?= money($s['balance']) ?></td>
                <td><span class="<?= Sale::BADGES[$s['status']] ?>"><?= Sale::STATUSES[$s['status']] ?></span></td>
                <td class="whitespace-nowrap text-right">
                    <a class="btn-light btn-sm" href="<?= url('/sales/' . (int) $s['id'] . '/receipt') ?>" target="_blank" data-receipt="<?= (int) $s['id'] ?>" data-title="Receipt · <?= e($s['invoice_no']) ?>">Receipt</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php include BASE_DIR . '/app/Views/partials/pagination.php'; ?>
</div>
