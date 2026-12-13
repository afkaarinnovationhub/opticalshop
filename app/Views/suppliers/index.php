<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Suppliers</h1>
        <p class="mt-1 text-sm text-slate-500">The companies you buy from. Debts and statements are under <a class="font-medium text-slate-900 underline underline-offset-2" href="<?= url('/purchases') ?>">Supplier debts</a>.</p>
    </div>
    <div class="flex gap-2">
        <a href="<?= url('/purchases') ?>" class="btn-light">Supplier debts</a>
        <a href="<?= url('/suppliers/create') ?>" data-modal class="btn-primary">+ New supplier</a>
    </div>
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
            <tr class="<?= $s['active'] ? '' : 'opacity-50' ?>">
                <td><div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-semibold text-slate-700"><?= e(mb_strtoupper(mb_substr($s['name'], 0, 1))) ?></span>
                    <span class="font-medium text-slate-900"><?= e($s['name']) ?></span></div></td>
                <td class="text-sm"><?= e($s['contact_person']) ?><div class="text-xs text-slate-500"><?= e($s['phone']) ?></div></td>
                <td class="text-sm"><?= $s['last_purchase'] ? e(format_date($s['last_purchase'])) : '<span class="text-slate-400">—</span>' ?></td>
                <td class="text-right tabular-nums"><?= money($s['purchased']) ?></td>
                <td class="text-right font-semibold tabular-nums <?= $s['owed'] > 0 ? 'text-red-600' : 'text-slate-400' ?>">
                    <?= money($s['owed']) ?><?= $s['overdue'] > 0 ? '<div class="text-xs font-normal text-amber-600">' . money($s['overdue']) . ' overdue</div>' : '' ?></td>
                <td class="text-right">
                    <div class="inline-flex gap-2">
                        <?php if ($s['owed'] > 0): ?>
                            <a class="btn-primary btn-sm" href="<?= url('/suppliers/' . (int) $s['id'] . '/pay') ?>" data-modal>Pay</a>
                        <?php endif; ?>
                        <a class="btn-light btn-sm" data-modal href="<?= url('/suppliers/' . (int) $s['id'] . '/edit') ?>">Edit</a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
