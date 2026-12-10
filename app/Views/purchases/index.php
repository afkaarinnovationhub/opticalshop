<?php use App\Models\Purchase; ?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Purchase invoices</h1>
        <p class="text-sm text-slate-500">Goods bought from suppliers and what is still owed<?= $f['branch'] ? '' : ' · all branches' ?>.</p>
    </div>
    <div class="flex gap-2">
        <a href="<?= url('/suppliers') ?>" class="btn-light">Suppliers</a>
        <a href="<?= url('/stock/in') ?>" class="btn-primary">+ Receive goods</a>
    </div>
</div>

<form method="get" action="<?= url('/purchases') ?>" class="card card-body mb-4 flex flex-wrap items-end gap-3">
    <div class="min-w-[12rem] flex-1"><label class="label" for="q">Search</label>
        <input class="input" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="PUR no, supplier invoice no, supplier"></div>
    <div><label class="label" for="supplier">Supplier</label>
        <select class="input" id="supplier" name="supplier"><option value="">All</option>
            <?php foreach ($suppliers as $id => $n): ?><option value="<?= (int) $id ?>" <?= (string) $f['supplier'] === (string) $id ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?>
        </select></div>
    <div><label class="label" for="status">Status</label>
        <select class="input" id="status" name="status">
            <?php foreach (['' => 'All', 'open' => 'Not fully paid', 'overdue' => 'Overdue', 'paid' => 'Paid', 'void' => 'Void'] as $k => $l): ?>
                <option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?></select></div>
    <div><label class="label" for="from">From</label><input class="input" type="date" id="from" name="from" value="<?= e($f['from']) ?>"></div>
    <div><label class="label" for="to">To</label><input class="input" type="date" id="to" name="to" value="<?= e($f['to']) ?>"></div>
    <button class="btn-light">Filter</button>
</form>

<div class="mb-4 grid gap-4 sm:grid-cols-4">
    <div class="card card-body"><div class="text-xs text-slate-500">Invoices</div><div class="text-xl font-semibold"><?= (int) $tot['n'] ?></div></div>
    <div class="card card-body"><div class="text-xs text-slate-500">Total bought</div><div class="text-xl font-semibold"><?= money($tot['total']) ?></div></div>
    <div class="card card-body"><div class="text-xs text-slate-500">Paid</div><div class="text-xl font-semibold text-emerald-600"><?= money($tot['paid']) ?></div></div>
    <div class="card card-body"><div class="text-xs text-slate-500">Still owed</div><div class="text-xl font-semibold <?= $tot['balance'] > 0 ? 'text-red-600' : '' ?>"><?= money($tot['balance']) ?></div></div>
</div>

<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>Invoice</th><th>Supplier</th><th>Date</th><th>Due</th><th class="text-right">Total</th><th class="text-right">Paid</th><th class="text-right">Owed</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="8" class="py-10 text-center text-slate-400">No purchase invoices found.</td></tr><?php endif; ?>
        <?php foreach ($rows as $p): ?>
            <tr class="cursor-pointer <?= $p['status'] === 'void' ? 'opacity-50' : '' ?>" onclick="if(!event.target.closest('a'))location.href='<?= url('/purchases/' . (int) $p['id']) ?>'">
                <td><a class="font-mono text-xs font-semibold hover:text-brand-600" href="<?= url('/purchases/' . (int) $p['id']) ?>"><?= e($p['purchase_no']) ?></a>
                    <div class="text-xs text-slate-400"><?= $p['type'] === 'opening' ? 'Old debt' : e($p['supplier_invoice_no']) ?></div></td>
                <td><a class="hover:text-brand-600" href="<?= url('/suppliers/' . (int) $p['supplier_id']) ?>"><?= e($p['supplier_name']) ?></a></td>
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
    <?php include BASE_DIR . '/app/Views/partials/pagination.php'; ?>
</div>
