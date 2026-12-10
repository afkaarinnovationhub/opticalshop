<?php
$total = count($result);
$isProducts = $imp['type'] === 'products';
$cols = $isProducts
    ? ['name' => 'Name', 'category_name' => 'Category', 'sale_price' => 'Price', 'cost_price' => 'Cost', 'opening_stock' => 'Opening', 'sku' => 'SKU', 'brand' => 'Brand']
    : ['full_name' => 'Name', 'phone' => 'Phone', 'phone2' => 'Phone 2', 'gender' => 'Gender', 'age' => 'Age', 'date_of_birth' => 'DOB', 'address' => 'Address'];
$shown = array_slice($result, 0, 100);
?>
<div class="mb-6">
    <a href="<?= url('/import/map') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Back to column matching</a>
    <h1 class="page-title mt-1">Step 3 · Preview &amp; confirm</h1>
    <p class="text-sm text-slate-500"><b><?= e($imp['original']) ?></b> → <?= e($imp['type']) ?><?= $isProducts ? ', opening stock into <b>' . e($branch['name']) . '</b>' : ', registered at <b>' . e($branch['name']) . '</b>' ?>.</p>
</div>

<div class="mb-4 grid max-w-3xl gap-4 sm:grid-cols-3">
    <div class="card card-body"><div class="text-sm text-slate-500">Rows in file</div><div class="text-2xl font-semibold"><?= $total ?></div></div>
    <div class="card card-body"><div class="text-sm text-slate-500">Ready to import</div><div class="text-2xl font-semibold text-emerald-600"><?= $valid ?></div></div>
    <div class="card card-body"><div class="text-sm text-slate-500">With errors (skipped)</div><div class="text-2xl font-semibold <?= $bad ? 'text-red-600' : '' ?>"><?= count($bad) ?></div></div>
</div>

<?php if ($bad): ?>
    <div class="card mb-4 border-red-200">
        <div class="border-b border-red-100 bg-red-50 px-5 py-3 text-sm font-semibold text-red-800">Rows with errors — fix them in Excel and re-upload, or import only the valid rows</div>
        <ul class="max-h-64 divide-y divide-slate-100 overflow-y-auto text-sm">
            <?php foreach ($bad as $r): ?>
                <li class="px-5 py-2"><span class="font-mono text-xs text-slate-400">Row <?= (int) $r['line'] ?></span>
                    <span class="font-medium text-slate-700"><?= e($r['data'][$isProducts ? 'name' : 'full_name'] ?: '(no name)') ?></span> —
                    <span class="text-red-700"><?= e(implode(' ', $r['errors'])) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card mb-4 overflow-x-auto">
    <div class="border-b border-slate-200 px-5 py-3 text-sm font-semibold text-slate-800">Preview<?= $total > 100 ? ' (first 100 rows)' : '' ?></div>
    <table class="table">
        <thead><tr><th>Row</th><?php foreach ($cols as $label): ?><th><?= e($label) ?></th><?php endforeach; ?><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($shown as $r): ?>
            <tr class="<?= $r['errors'] ? 'bg-red-50/60' : '' ?>">
                <td class="font-mono text-xs text-slate-400"><?= (int) $r['line'] ?></td>
                <?php foreach (array_keys($cols) as $k): $val = $r['data'][$k] ?? ''; ?>
                    <td class="<?= in_array($k, ['sale_price', 'cost_price'], true) ? 'tabular-nums' : '' ?>"><?= e(in_array($k, ['sale_price', 'cost_price'], true) ? money($val) : $val) ?></td>
                <?php endforeach; ?>
                <td><?= $r['errors'] ? '<span class="badge-red">Error</span>' : '<span class="badge-green">OK</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="flex max-w-5xl flex-wrap justify-between gap-2">
    <form method="post" action="<?= url('/import/cancel') ?>"><?= csrf_field() ?><button class="btn-light">Cancel import</button></form>
    <?php if ($valid): ?>
        <form method="post" action="<?= url('/import/run') ?>" data-confirm="Import <?= $valid ?> <?= e($imp['type']) ?><?= $bad ? ' and skip ' . count($bad) . ' rows with errors' : '' ?>?">
            <?= csrf_field() ?>
            <button class="btn-primary">Import <?= $valid ?> <?= e($imp['type']) ?><?= $bad ? ' (skip ' . count($bad) . ')' : '' ?></button>
        </form>
    <?php endif; ?>
</div>
