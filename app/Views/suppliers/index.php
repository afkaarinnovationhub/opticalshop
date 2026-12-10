<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Suppliers</h1>
        <p class="text-sm text-slate-500">Who you buy from, what you owe them, and what you have paid.</p>
    </div>
    <div class="flex gap-2">
        <a href="<?= url('/purchases') ?>" class="btn-light">Purchase invoices</a>
        <a href="<?= url('/stock/in') ?>" class="btn-light">Receive goods</a>
        <a href="<?= url('/suppliers/create') ?>" data-modal class="btn-primary">+ New supplier</a>
    </div>
</div>

<div class="mb-4 grid gap-4 sm:grid-cols-3">
    <div class="card card-body"><div class="text-xs text-slate-500">Suppliers</div><div class="mt-1 text-xl font-semibold"><?= count($suppliers) ?></div></div>
    <a href="<?= url('/suppliers', ['filter' => 'owing']) ?>" class="card card-body block hover:border-brand-300">
        <div class="text-xs text-slate-500">You owe suppliers (all)</div>
        <div class="mt-1 text-xl font-semibold <?= $owedTotal > 0 ? 'text-red-600' : 'text-emerald-600' ?>"><?= money($owedTotal) ?></div></a>
    <a href="<?= url('/purchases', ['status' => 'overdue']) ?>" class="card card-body block hover:border-brand-300">
        <div class="text-xs text-slate-500">Overdue (past due date)</div>
        <div class="mt-1 text-xl font-semibold text-amber-600"><?= money(array_sum(array_column($suppliers, 'overdue'))) ?></div></a>
</div>

<form method="get" action="<?= url('/suppliers') ?>" class="card card-body mb-4 flex flex-wrap items-end gap-3">
    <div class="min-w-[14rem] flex-1"><label class="label" for="q">Search</label>
        <input class="input" id="q" name="q" value="<?= e($q) ?>" placeholder="Name, phone or contact person"></div>
    <div><label class="label" for="filter">Show</label>
        <select class="input" id="filter" name="filter">
            <?php foreach (['' => 'Active', 'owing' => 'We owe money', 'inactive' => 'Inactive', 'all' => 'All'] as $k => $l): ?>
                <option value="<?= $k ?>" <?= $filter === $k ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
        </select></div>
    <button class="btn-light">Filter</button>
</form>

<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>Supplier</th><th>Contact</th><th>Last purchase</th><th class="text-right">Total bought</th><th class="text-right">We owe</th><th></th></tr></thead>
        <tbody>
        <?php if (!$suppliers): ?><tr><td colspan="6" class="py-10 text-center text-slate-400">No suppliers yet. Add your first supplier.</td></tr><?php endif; ?>
        <?php foreach ($suppliers as $s): ?>
            <tr class="cursor-pointer <?= $s['active'] ? '' : 'opacity-50' ?>" onclick="if(!event.target.closest('a'))location.href='<?= url('/suppliers/' . (int) $s['id']) ?>'">
                <td><a class="font-medium text-slate-800 hover:text-brand-600" href="<?= url('/suppliers/' . (int) $s['id']) ?>"><?= e($s['name']) ?></a></td>
                <td class="text-sm"><?= e($s['contact_person']) ?><div class="text-xs text-slate-500"><?= e($s['phone']) ?></div></td>
                <td class="text-sm"><?= $s['last_purchase'] ? e(format_date($s['last_purchase'])) : '<span class="text-slate-400">—</span>' ?></td>
                <td class="text-right tabular-nums"><?= money($s['purchased']) ?></td>
                <td class="text-right font-semibold tabular-nums <?= $s['owed'] > 0 ? 'text-red-600' : 'text-slate-400' ?>">
                    <?= money($s['owed']) ?><?= $s['overdue'] > 0 ? '<div class="text-xs font-normal text-amber-600">' . money($s['overdue']) . ' overdue</div>' : '' ?></td>
                <td class="text-right"><a class="btn-light btn-sm" href="<?= url('/suppliers/' . (int) $s['id']) ?>">Open</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
