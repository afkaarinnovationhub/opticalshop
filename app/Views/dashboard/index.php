<?php
use App\Core\Auth;
use App\Core\Permission;
use App\Services\JobOrderService as J;

$me = Auth::user();
$pos = can('pos.use');

// KPI tiles: [label, value, hint, link, tone]
$tiles = [];
if ($pos) {
    $tiles[] = ["Today's sales", money($sales['total']), $sales['count'] . ' invoice' . ($sales['count'] === 1 ? '' : 's'), url('/sales'), ''];
    $tiles[] = ['Received today', money($sales['received']), 'All payment methods', url('/reports/payments', ['from' => date('Y-m-d'), 'to' => date('Y-m-d')]), 'text-emerald-600'];
}
$tiles[] = ['Exams today', (string) $exams_today, $customers_today . ' new customer' . ($customers_today === 1 ? '' : 's'), url('/exams'), ''];
$tiles[] = ['Open job orders', (string) $jobs['open'], $jobs['ready'] . ' ready for pickup', url('/job-orders'), ''];
if ($jobs['overdue']) {
    $tiles[] = ['Overdue jobs', (string) $jobs['overdue'], 'Promised date passed', url('/job-orders', ['overdue' => 1]), 'text-red-600'];
}
if ($pos) {
    $tiles[] = ['Owed by customers', money($outstanding), 'Open balances', can('reports.view') ? url('/reports/outstanding') : url('/payments'), $outstanding > 0 ? 'text-red-600' : ''];
}
if (isset($payables)) {
    $tiles[] = ['Owed to suppliers', money($payables), 'Unpaid purchase invoices', url('/suppliers', ['filter' => 'owing']), $payables > 0 ? 'text-amber-600' : ''];
}
if (isset($low_count)) {
    $tiles[] = ['Low stock items', (string) $low_count, 'At or below reorder level', url('/stock/low'), $low_count ? 'text-amber-600' : ''];
}
?>
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="page-title">Welcome, <?= e($me['full_name']) ?></h1>
        <p class="text-sm text-slate-500"><?= e(Permission::ROLES[$me['role']]) ?> · <?= $branch ? e($branch['name']) : 'All branches' ?> · <?= e(date('l, d M Y')) ?></p>
    </div>
    <div class="flex flex-wrap gap-2">
        <?php if ($pos && Auth::branchId()): ?><a href="<?= url('/pos') ?>" class="btn-primary">New sale (POS)</a><?php endif; ?>
        <?php if (can('exams.manage')): ?><a href="<?= url('/exams/create') ?>" class="btn-<?= $pos ? 'light' : 'primary' ?>">New eye exam</a><?php endif; ?>
        <?php if (can('customers.create')): ?><a href="<?= url('/customers/create') ?>" class="btn-light">New customer</a><?php endif; ?>
    </div>
</div>

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-<?= min(count($tiles), 6) ?>">
    <?php foreach ($tiles as [$label, $value, $hint, $link, $tone]): ?>
        <a href="<?= e($link) ?>" class="card card-body block transition hover:border-brand-300">
            <div class="text-sm text-slate-500"><?= e($label) ?></div>
            <div class="mt-1 text-2xl font-semibold tabular-nums <?= $tone ?: 'text-slate-800' ?>"><?= e($value) ?></div>
            <div class="mt-1 text-xs text-slate-400"><?= e($hint) ?></div>
        </a>
    <?php endforeach; ?>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
    <?php if ($pos): ?>
        <!-- Sales trend: single series, thin rounded bars, hover tooltip -->
        <?php
        $max = max(1, max(array_column($trend, 'total')));
        $best = array_reduce($trend, fn ($c, $t) => $t['total'] > ($c['total'] ?? -1) ? $t : $c, []);
        $sum14 = array_sum(array_column($trend, 'total'));
        ?>
        <div class="card xl:col-span-2">
            <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-slate-200 px-5 py-3">
                <h2 class="font-semibold text-slate-800">Net sales · last 14 days</h2>
                <span class="text-sm text-slate-500">Total <b class="text-slate-800"><?= money($sum14) ?></b></span>
            </div>
            <div class="px-5 pb-4 pt-6" x-data="{ tip: null }">
                <div class="relative flex h-48 items-end gap-1.5 border-b border-slate-300" role="img" aria-label="Net sales per day for the last 14 days">
                    <?php foreach ($trend as $t): $h = $t['total'] > 0 ? max(2, round($t['total'] / $max * 100)) : 0; $isToday = $t['day'] === date('Y-m-d'); ?>
                        <div class="group relative flex h-full flex-1 items-end justify-center"
                             @mouseenter="tip = <?= e(json_encode(['d' => format_date($t['day'], 'D d M'), 'v' => money($t['total']), 'n' => $t['count']])) ?>" @mouseleave="tip = null">
                            <?php if ($t['day'] === ($best['day'] ?? null) && $t['total'] > 0): ?>
                                <span class="absolute -top-5 whitespace-nowrap text-[11px] font-medium text-slate-600" style="bottom: calc(<?= $h ?>% + 4px); top: auto"><?= e(money($t['total'])) ?></span>
                            <?php endif; ?>
                            <div class="w-full max-w-[22px] rounded-t transition-colors <?= $isToday ? 'bg-brand-600' : 'bg-brand-500/70 group-hover:bg-brand-600' ?>" style="height: <?= $h ?>%"></div>
                        </div>
                    <?php endforeach; ?>
                    <div x-show="tip" x-cloak class="pointer-events-none absolute -top-2 right-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs shadow-lg">
                        <div class="font-medium text-slate-800" x-text="tip && tip.d"></div>
                        <div class="text-slate-600"><span x-text="tip && tip.v"></span> · <span x-text="tip && (tip.n + ' invoices')"></span></div>
                    </div>
                </div>
                <div class="mt-1.5 flex gap-1.5 text-center text-[10px] text-slate-400">
                    <?php foreach ($trend as $i => $t): ?><div class="flex-1"><?= $i % 2 === 1 || $i === 13 ? e(date('d', strtotime($t['day']))) : '' ?></div><?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="border-b border-slate-200 px-5 py-3"><h2 class="font-semibold text-slate-800">Received today by method</h2></div>
            <?php if (!$by_method): ?>
                <p class="px-5 py-8 text-center text-sm text-slate-400">No payments yet today.</p>
            <?php else: $mx = max(array_column($by_method, 'amount')); ?>
                <ul class="space-y-3 px-5 py-4 text-sm">
                    <?php foreach ($by_method as $m): ?>
                        <li>
                            <div class="flex justify-between"><span class="text-slate-700"><?= e($m['name']) ?></span><span class="font-medium tabular-nums"><?= money($m['amount']) ?></span></div>
                            <div class="mt-1 h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full bg-brand-500" style="width: <?= round($m['amount'] / $mx * 100) ?>%"></div></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Ready for pickup -->
    <div class="card">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
            <h2 class="font-semibold text-slate-800">Ready for pickup</h2>
            <a class="text-xs text-brand-600 hover:underline" href="<?= url('/job-orders') ?>">Job board &rarr;</a>
        </div>
        <?php if (!$ready): ?><p class="px-5 py-8 text-center text-sm text-slate-400">No glasses waiting.</p><?php endif; ?>
        <ul class="divide-y divide-slate-100 text-sm">
            <?php foreach ($ready as $j): ?>
                <li><a class="flex items-center justify-between gap-3 px-5 py-2.5 hover:bg-slate-50" href="<?= url('/job-orders/' . (int) $j['id']) ?>">
                    <span><span class="font-medium text-slate-800"><?= e($j['full_name']) ?></span><span class="block text-xs text-slate-400"><?= e($j['job_no']) ?> · <?= e($j['phone']) ?></span></span>
                    <?= (float) $j['balance'] > 0 ? '<span class="badge-red">Owes ' . money($j['balance']) . '</span>' : '<span class="badge-green">Paid</span>' ?>
                </a></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <!-- Overdue jobs -->
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-3"><h2 class="font-semibold text-slate-800">Overdue jobs</h2></div>
        <?php if (!$overdue): ?><p class="px-5 py-8 text-center text-sm text-slate-400">Nothing overdue. 👍</p><?php endif; ?>
        <ul class="divide-y divide-slate-100 text-sm">
            <?php foreach ($overdue as $j): ?>
                <li><a class="flex items-center justify-between gap-3 px-5 py-2.5 hover:bg-slate-50" href="<?= url('/job-orders/' . (int) $j['id']) ?>">
                    <span><span class="font-medium text-slate-800"><?= e($j['full_name']) ?></span><span class="block text-xs text-slate-400"><?= e($j['job_no']) ?> · <?= e(J::STATUSES[$j['status']]) ?></span></span>
                    <span class="text-xs font-semibold text-red-600">Due <?= e(format_date($j['promised_date'], 'd M')) ?></span>
                </a></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <?php if ($pos): ?>
        <div class="card">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                <h2 class="font-semibold text-slate-800">Recent sales</h2>
                <a class="text-xs text-brand-600 hover:underline" href="<?= url('/sales') ?>">All sales &rarr;</a>
            </div>
            <?php if (!$recent): ?><p class="px-5 py-8 text-center text-sm text-slate-400">No sales yet.</p><?php endif; ?>
            <ul class="divide-y divide-slate-100 text-sm">
                <?php foreach ($recent as $s): ?>
                    <li><a class="flex items-center justify-between gap-3 px-5 py-2.5 hover:bg-slate-50 <?= $s['status'] === 'void' ? 'opacity-50' : '' ?>" href="<?= url('/sales/' . (int) $s['id']) ?>">
                        <span><span class="font-mono text-xs text-slate-700"><?= e($s['invoice_no']) ?></span><span class="block text-xs text-slate-400"><?= e($s['full_name'] ?? 'Walk-in') ?> · <?= e(date('H:i', strtotime($s['created_at']))) ?></span></span>
                        <span class="text-right"><span class="block font-medium tabular-nums"><?= money($s['total']) ?></span>
                            <?php if ($s['status'] === 'void'): ?><span class="text-xs">Void</span><?php elseif ((float) $s['balance'] > 0): ?><span class="text-xs text-red-600">Owes <?= money($s['balance']) ?></span><?php endif; ?></span>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (isset($low)): ?>
        <div class="card">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                <h2 class="font-semibold text-slate-800">Low stock</h2>
                <a class="text-xs text-brand-600 hover:underline" href="<?= url('/stock/low') ?>">All &rarr;</a>
            </div>
            <?php if (!$low): ?><p class="px-5 py-8 text-center text-sm text-slate-400">Stock levels are fine.</p><?php endif; ?>
            <ul class="divide-y divide-slate-100 text-sm">
                <?php foreach ($low as $l): ?>
                    <li><a class="flex items-center justify-between gap-3 px-5 py-2.5 hover:bg-slate-50" href="<?= url('/products/' . (int) $l['id']) ?>">
                        <span class="text-slate-800"><?= e($l['name']) ?><span class="block text-xs text-slate-400"><?= e($l['sku']) ?><?= Auth::branchId() ? '' : ' · ' . e($l['branch_name']) ?></span></span>
                        <span class="<?= $l['quantity'] <= 0 ? 'badge-red' : 'badge-yellow' ?>"><?= (int) $l['quantity'] ?> / <?= (int) $l['reorder_level'] ?></span>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (isset($exams) && !$pos || (isset($exams) && Auth::isAdmin())): ?>
        <div class="card">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                <h2 class="font-semibold text-slate-800"><?= Auth::role() === 'doctor' ? 'My exams today' : 'Exams today' ?></h2>
                <a class="text-xs text-brand-600 hover:underline" href="<?= url('/exams') ?>">All &rarr;</a>
            </div>
            <?php if (!$exams): ?><p class="px-5 py-8 text-center text-sm text-slate-400">No exams yet today.</p><?php endif; ?>
            <ul class="divide-y divide-slate-100 text-sm">
                <?php foreach ($exams as $ex): ?>
                    <li><a data-modal class="flex items-center justify-between gap-3 px-5 py-2.5 hover:bg-slate-50" href="<?= url('/exams/' . (int) $ex['id']) ?>">
                        <span class="font-medium text-slate-800"><?= e($ex['full_name']) ?></span>
                        <span class="text-xs text-slate-400"><?= e(date('H:i', strtotime($ex['created_at']))) ?><?= Auth::role() === 'doctor' ? '' : ' · ' . e($ex['doctor'] ?? '') ?></span>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>
