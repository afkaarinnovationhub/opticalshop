<?php
use App\Core\Auth;

[$rTitle, $desc, , $usesDates] = $meta;
$cols = $report['columns'];
$cell = function ($v, string $type): string {
    if ($v === null || $v === '') {
        return '';
    }
    if (!is_numeric($v) && $type !== 'date') {
        return e($v);
    }
    return match ($type) {
        'money' => e(money($v)),
        'pct'   => e(number_format((float) $v, 1)) . '%',
        'int'   => e(number_format((int) $v)),
        'date'  => e(format_date((string) $v, strlen((string) $v) > 10 ? 'd M Y H:i' : 'd M Y')),
        default => e($v),
    };
};
$isNum = fn ($t) => in_array($t, ['money', 'pct', 'int'], true);
$exportQuery = array_merge($_GET, ['export' => 'csv']);
$branchLabel = $f['branch'] ? ($branches[$f['branch']] ?? (Auth::user()['branch_name'] ?? '')) : 'All branches';
?>
<div class="mb-4 flex flex-wrap items-start justify-between gap-3">
    <div>
        <a href="<?= url('/reports') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Reports</a>
        <h1 class="page-title mt-1"><?= e($rTitle) ?></h1>
        <p class="text-sm text-slate-500"><?= e($branchLabel) ?><?= $usesDates ? ' · ' . e(format_date($f['from'])) . ' – ' . e(format_date($f['to'])) : '' ?></p>
    </div>
    <div class="flex gap-2">
        <button type="button" onclick="window.print()" class="btn-light">Print</button>
        <a href="<?= e(url('/reports/' . $key, $exportQuery)) ?>" class="btn-primary">⬇ Export CSV</a>
    </div>
</div>

<form method="get" action="<?= url('/reports/' . $key) ?>" class="card card-body mb-4 flex flex-wrap items-end gap-3 print:hidden">
    <?php if ($usesDates): ?>
        <div><label class="label" for="from">From</label><input class="input" type="date" id="from" name="from" value="<?= e($f['from']) ?>"></div>
        <div><label class="label" for="to">To</label><input class="input" type="date" id="to" name="to" value="<?= e($f['to']) ?>"></div>
        <div class="flex flex-wrap gap-1 pb-0.5">
            <?php foreach (['Today' => [date('Y-m-d'), date('Y-m-d')], 'Yesterday' => [date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))],
                            'This month' => [date('Y-m-01'), date('Y-m-d')], 'Last month' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last month'))],
                            'This year' => [date('Y-01-01'), date('Y-m-d')]] as $label => [$a, $b]): ?>
                <a class="rounded-full border border-slate-200 px-2.5 py-1 text-xs <?= $f['from'] === $a && $f['to'] === $b ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 hover:bg-slate-50' ?>"
                   href="<?= e(url('/reports/' . $key, array_merge($_GET, ['from' => $a, 'to' => $b]))) ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if (Auth::isAdmin()): ?>
        <div>
            <label class="label" for="branch">Branch</label>
            <select class="input" id="branch" name="branch">
                <option value="0">All branches</option>
                <?php foreach ($branches as $id => $name): ?><option value="<?= (int) $id ?>" <?= (int) $f['branch'] === (int) $id ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <?php if ($key === 'sales'): ?>
        <div><label class="label" for="group">Group by</label>
            <select class="input" id="group" name="group"><option value="day">Day</option><option value="month" <?= $f['group'] === 'month' ? 'selected' : '' ?>>Month</option></select></div>
    <?php endif; ?>
    <?php if (in_array($key, ['best', 'profit'], true)): ?>
        <div><label class="label" for="by">Show by</label>
            <select class="input" id="by" name="by"><option value="product">Product</option><option value="category" <?= $f['by'] === 'category' ? 'selected' : '' ?>>Category</option></select></div>
    <?php endif; ?>
    <button class="btn-light">Apply</button>
</form>

<?php if (!empty($report['summary'])): ?>
    <div class="mb-4 grid gap-4 sm:grid-cols-4">
        <?php foreach ($report['summary'] as $label => $v): ?>
            <div class="card card-body">
                <div class="text-xs text-slate-500"><?= e($label) ?></div>
                <div class="mt-1 text-xl font-semibold tabular-nums <?= $label === 'Net profit' ? ($v >= 0 ? 'text-emerald-600' : 'text-red-600') : '' ?>"><?= money($v) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr>
            <?php foreach ($cols as [$label, $type]): ?><th class="<?= $isNum($type) ? 'text-right' : '' ?>"><?= e($label) ?></th><?php endforeach; ?>
        </tr></thead>
        <tbody>
        <?php if (!$report['rows']): ?>
            <tr><td colspan="<?= count($cols) ?>" class="py-10 text-center text-slate-400">No data for this period.</td></tr>
        <?php endif; ?>
        <?php foreach ($report['rows'] as $r): ?>
            <tr>
                <?php foreach ($cols as $k => [, $type]): ?>
                    <td class="<?= $isNum($type) ? 'text-right tabular-nums' : '' ?><?= $k === 'status' && ($r[$k] ?? '') === 'Out' ? ' text-red-600 font-medium' : ($k === 'status' && ($r[$k] ?? '') === 'Low' ? ' text-amber-600 font-medium' : '') ?>"><?= $cell($r[$k] ?? '', $type) ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <?php if ($report['totals'] && $report['rows']): ?>
            <tfoot><tr class="border-t-2 border-slate-300 bg-slate-50 font-semibold">
                <?php foreach ($cols as $k => [, $type]): ?>
                    <td class="px-4 py-3 <?= $isNum($type) ? 'text-right tabular-nums' : '' ?>"><?= $cell($report['totals'][$k] ?? '', $type) ?></td>
                <?php endforeach; ?>
            </tr></tfoot>
        <?php endif; ?>
    </table>
</div>
<?php if (!empty($report['note'])): ?><p class="mt-3 text-xs text-slate-500"><?= e($report['note']) ?></p><?php endif; ?>
