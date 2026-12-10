<?php
/** Friendly labels and colours for the most important audit actions. */
$labels = [
    'login' => ['Login', 'badge-gray'], 'login.failed' => ['Failed login', 'badge-red'], 'logout' => ['Logout', 'badge-gray'],
    'sale.void' => ['Sale voided', 'badge-red'], 'stock.adjust' => ['Stock adjusted', 'badge-yellow'],
    'product.price' => ['Price changed', 'badge-yellow'], 'joborder.deliver_override' => ['Delivered with balance', 'badge-red'],
    'joborder.status' => ['Job status', 'badge-blue'], 'user.create' => ['User created', 'badge-purple'], 'user.update' => ['User changed', 'badge-purple'],
    'user.password_change' => ['Password changed', 'badge-purple'],
    'report.export' => ['Report exported', 'badge-gray'],
    'supplier.create' => ['Supplier added', 'badge-purple'], 'supplier.update' => ['Supplier changed', 'badge-purple'],
    'purchase.create' => ['Purchase invoice', 'badge-blue'], 'purchase.opening' => ['Old supplier debt', 'badge-yellow'],
    'purchase.void' => ['Purchase voided', 'badge-red'], 'supplier.payment' => ['Supplier paid', 'badge-green'],
    'supplier.payment_void' => ['Supplier payment voided', 'badge-red'], 'customer.delete' => ['Customer deleted', 'badge-red'],
    'customer.update' => ['Customer changed', 'badge-gray'], 'product.create' => ['Product created', 'badge-gray'],
    'product.update' => ['Product changed', 'badge-gray'], 'product.delete' => ['Product deleted', 'badge-red'],
    'exam.update' => ['Exam edited', 'badge-gray'], 'settings.update' => ['Settings changed', 'badge-yellow'],
    'branch.create' => ['Branch created', 'badge-purple'], 'branch.update' => ['Branch changed', 'badge-purple'],
    'import.customers' => ['Customers imported', 'badge-blue'], 'import.products' => ['Products imported', 'badge-blue'],
];
/** Render details JSON as compact "key: value" text; [old, new] pairs become "old → new". */
$details = function (?string $json): string {
    if (!$json) {
        return '';
    }
    $d = json_decode($json, true);
    if (!is_array($d)) {
        return e($json);
    }
    $parts = [];
    foreach ($d as $k => $v) {
        if (is_array($v) && array_keys($v) === [0, 1] && !is_array($v[0])) {
            $v = ($v[0] === null || $v[0] === '' ? '∅' : $v[0]) . ' → ' . ($v[1] === null || $v[1] === '' ? '∅' : $v[1]);
        } elseif (is_array($v)) {
            $v = json_encode($v, JSON_UNESCAPED_UNICODE);
        } elseif (is_bool($v)) {
            $v = $v ? 'yes' : 'no';
        }
        $parts[] = '<span class="text-slate-400">' . e(str_replace('_', ' ', (string) $k)) . ':</span> ' . e((string) $v);
    }
    return implode(' · ', $parts);
};
?>
<div class="mb-4 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="page-title">Audit log</h1>
        <p class="text-sm text-slate-500">Read-only record of sensitive actions. Entries cannot be edited or deleted from the app.</p>
    </div>
    <a href="<?= e(url('/audit', array_merge($_GET, ['export' => 'csv']))) ?>" class="btn-primary">⬇ Export CSV</a>
</div>

<form method="get" action="<?= url('/audit') ?>" class="card card-body mb-4 flex flex-wrap items-end gap-3">
    <div><label class="label" for="from">From</label><input class="input" type="date" id="from" name="from" value="<?= e($f['from']) ?>"></div>
    <div><label class="label" for="to">To</label><input class="input" type="date" id="to" name="to" value="<?= e($f['to']) ?>"></div>
    <div>
        <label class="label" for="action">Action</label>
        <select class="input" id="action" name="action">
            <option value="">All</option>
            <?php foreach ($actions as $a): ?><option value="<?= e($a) ?>" <?= $f['action'] === $a ? 'selected' : '' ?>><?= e($labels[$a][0] ?? $a) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="label" for="user">User</label>
        <select class="input" id="user" name="user">
            <option value="">All</option>
            <?php foreach ($users as $id => $name): ?><option value="<?= (int) $id ?>" <?= $f['user'] === (int) $id ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?>
        </select>
    </div>
    <?php if (count($branches) > 1): ?>
        <div>
            <label class="label" for="branch">Branch</label>
            <select class="input" id="branch" name="branch">
                <option value="">All</option>
                <?php foreach ($branches as $id => $name): ?><option value="<?= (int) $id ?>" <?= $f['branch'] === (int) $id ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <div class="min-w-[10rem] flex-1"><label class="label" for="q">Search details</label><input class="input" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="invoice, product, username…"></div>
    <button class="btn-light">Filter</button>
</form>

<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th><th>Branch / IP</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="5" class="py-10 text-center text-slate-400">No entries in this period.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): [$label, $badge] = $labels[$r['action']] ?? [$r['action'], 'badge-gray']; ?>
            <tr>
                <td class="whitespace-nowrap text-xs text-slate-500"><?= e(format_datetime($r['created_at'])) ?></td>
                <td class="whitespace-nowrap"><?= e($r['user_name'] ?? '—') ?></td>
                <td class="whitespace-nowrap"><span class="<?= $badge ?>"><?= e($label) ?></span>
                    <?php if ($r['entity_type'] && $r['entity_id']): ?><div class="mt-0.5 text-xs text-slate-400"><?= e($r['entity_type']) ?> #<?= (int) $r['entity_id'] ?></div><?php endif; ?></td>
                <td class="max-w-xl text-xs leading-relaxed text-slate-700"><?= $details($r['details']) ?></td>
                <td class="whitespace-nowrap text-xs text-slate-500"><?= e($r['branch_name'] ?? '') ?><div><?= e($r['ip_address']) ?></div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php include BASE_DIR . '/app/Views/partials/pagination.php'; ?>
</div>
