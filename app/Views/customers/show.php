<?php
/**
 * Customer profile / history - full page at /customers/C-000123.
 * Tabs: Prescriptions (date list + selected exam in full + changes vs previous), Purchases, Job orders.
 */
use App\Models\Customer;
use App\Models\Sale;
use App\Services\JobOrderService as J;
use App\Services\Prescription as Rx;

$c = $customer;
$age = customer_age($c);
$spent = array_sum(array_map(fn ($s) => $s['status'] === 'void' ? 0 : (float) $s['total'], $sales));
$openJobs = count(array_filter($jobs, fn ($j) => in_array($j['status'], J::OPEN, true)));

/** Differences between an exam and the previous one: ["Right DV SPH: −1.00 → −1.25", ...] */
$changes = function (array $now, ?array $prev): array {
    if (!$prev) {
        return [];
    }
    $out = [];
    foreach (['od' => 'Right', 'os' => 'Left'] as $eye => $eyeLabel) {
        foreach (['dv' => 'DV', 'nv' => 'NV'] as $row => $rowLabel) {
            foreach (['sph' => 'SPH', 'cyl' => 'CYL', 'axis' => 'AXIS'] as $col => $colLabel) {
                $k = "{$eye}_{$row}_{$col}";
                $a = $prev[$k];
                $b = $now[$k];
                if ((string) $a === (string) $b || ($a !== null && $b !== null && abs((float) $a - (float) $b) < 0.001)) {
                    continue;
                }
                $fmt = $col === 'axis' ? fn ($v) => $v === null ? '—' : Rx::axis($v) : fn ($v) => $v === null ? '—' : Rx::show($v);
                $out[] = "$eyeLabel $rowLabel $colLabel: " . $fmt($a) . ' → ' . $fmt($b);
            }
        }
        $k = "{$eye}_add";
        if ((string) $prev[$k] !== (string) $now[$k] && !($prev[$k] !== null && $now[$k] !== null && abs((float) $prev[$k] - (float) $now[$k]) < 0.001)) {
            $out[] = "$eyeLabel ADD: " . ($prev[$k] === null ? '—' : Rx::show($prev[$k])) . ' → ' . ($now[$k] === null ? '—' : Rx::show($now[$k]));
        }
    }
    return $out;
};
?>
<!-- Header -->
<div class="mb-5 flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-center gap-4">
        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xl font-semibold text-brand-700"><?= e(mb_strtoupper(mb_substr($c['full_name'], 0, 1))) ?></div>
        <div>
            <a href="<?= url('/customers') ?>" class="text-sm text-slate-500 hover:text-slate-700">&larr; Customers</a>
            <h1 class="page-title"><?= e($c['full_name']) ?></h1>
            <p class="text-sm text-slate-500">
                <span class="font-mono"><?= e($c['customer_code']) ?></span> ·
                <a class="hover:text-brand-600" href="tel:<?= e($c['phone']) ?>"><?= e($c['phone']) ?></a><?= $c['phone2'] ? ' / ' . e($c['phone2']) : '' ?>
                <?= ($g = Customer::GENDERS[$c['gender']] ?? null) ? ' · ' . e($g) : '' ?><?= $age !== null ? ' · ' . $age . ' yrs' : '' ?>
            </p>
        </div>
    </div>
    <div class="flex flex-wrap gap-2">
        <?php if (can('exams.manage')): ?>
            <a href="<?= url('/exams/create', ['customer_id' => (int) $c['id']]) ?>" data-modal class="btn-primary">+ New eye exam</a>
        <?php endif; ?>
        <?php if (can('pos.use')): ?>
            <a href="<?= url('/pos', ['customer_id' => (int) $c['id']]) ?>" class="btn-light">New sale</a>
        <?php endif; ?>
        <?php if (can('customers.edit')): ?>
            <a href="<?= url('/customers/' . (int) $c['id'] . '/edit') ?>" data-modal class="btn-light">Edit</a>
        <?php endif; ?>
        <?php if (can('customers.delete')): ?>
            <form method="post" action="<?= url('/customers/' . (int) $c['id'] . '/delete') ?>"
                  data-confirm="Delete <?= e($c['full_name']) ?> (<?= e($c['customer_code']) ?>)? Their history stays in the database but they will no longer appear in searches.">
                <?= csrf_field() ?>
                <button class="btn-light text-red-600">Delete</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Summary -->
<div class="mb-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="card card-body">
        <div class="text-xs text-slate-500">Eye exams</div>
        <div class="mt-1 text-xl font-semibold"><?= count($exams) ?></div>
        <div class="text-xs text-slate-400"><?= $exams ? 'Last: ' . e(format_date($exams[0]['exam_date'])) : 'None yet' ?></div>
    </div>
    <div class="card card-body">
        <div class="text-xs text-slate-500">Purchases</div>
        <div class="mt-1 text-xl font-semibold"><?= money($spent) ?></div>
        <div class="text-xs text-slate-400"><?= count(array_filter($sales, fn ($s) => $s['status'] !== 'void')) ?> invoice(s)</div>
    </div>
    <div class="card card-body">
        <div class="text-xs text-slate-500">Balance owed</div>
        <div class="mt-1 text-xl font-semibold <?= $balance > 0 ? 'text-red-600' : 'text-emerald-600' ?>"><?= money($balance) ?></div>
        <div class="text-xs text-slate-400">All branches</div>
    </div>
    <div class="card card-body">
        <div class="text-xs text-slate-500">Job orders</div>
        <div class="mt-1 text-xl font-semibold"><?= count($jobs) ?></div>
        <div class="text-xs text-slate-400"><?= $openJobs ?> open</div>
    </div>
</div>

<?php if ($c['address'] || $c['notes']): ?>
    <div class="card card-body mb-5 text-sm">
        <?php if ($c['address']): ?><div><span class="text-slate-500">Address:</span> <?= e($c['address']) ?></div><?php endif; ?>
        <?php if ($c['notes']): ?><div class="mt-1 whitespace-pre-line"><span class="text-slate-500">Notes:</span> <?= e($c['notes']) ?></div><?php endif; ?>
    </div>
<?php endif; ?>

<!-- Tabs -->
<div x-data="{ tab: 'rx', sel: 0 }">
    <div class="mb-4 flex gap-1 border-b border-slate-200">
        <?php foreach (['rx' => ['Prescriptions', count($exams)], 'sales' => ['Purchases', count($sales)], 'jobs' => ['Job orders', count($jobs)]] as $k => [$label, $n]): ?>
            <button type="button" @click="tab = '<?= $k ?>'" class="-mb-px border-b-2 px-4 py-2.5 text-sm font-medium"
                    :class="tab === '<?= $k ?>' ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-500 hover:text-slate-800'">
                <?= e($label) ?> <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600"><?= (int) $n ?></span>
            </button>
        <?php endforeach; ?>
    </div>

    <!-- Prescriptions -->
    <div x-show="tab === 'rx'">
        <?php if (!$exams): ?>
            <div class="card card-body py-10 text-center text-sm text-slate-400">No eye exams yet.</div>
        <?php else: ?>
        <div class="grid gap-5 lg:grid-cols-4">
            <!-- Exam list (newest first) -->
            <div class="card h-fit overflow-hidden lg:col-span-1">
                <div class="border-b border-slate-200 px-4 py-2.5 text-xs font-semibold uppercase tracking-wide text-slate-500">Exam history</div>
                <ol class="max-h-[32rem] divide-y divide-slate-100 overflow-y-auto">
                    <?php foreach ($exams as $i => $ex): ?>
                        <li>
                            <button type="button" @click="sel = <?= $i ?>" class="flex w-full items-start gap-3 px-4 py-3 text-left"
                                    :class="sel === <?= $i ?> ? 'bg-brand-50' : 'hover:bg-slate-50'">
                                <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full" :class="sel === <?= $i ?> ? 'bg-brand-600' : 'bg-slate-300'"></span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-slate-800"><?= e(format_date($ex['exam_date'])) ?>
                                        <?php if ($i === 0): ?><span class="badge-blue ml-1">Latest</span><?php endif; ?></span>
                                    <span class="block truncate text-xs text-slate-500">Dr. <?= e($ex['doctor_name'] ?? '—') ?></span>
                                    <span class="block truncate font-mono text-[11px] text-slate-400"><?= e(Rx::summary($ex)) ?></span>
                                </span>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>

            <!-- Selected exam -->
            <div class="lg:col-span-3">
                <?php foreach ($exams as $i => $ex): $diff = $changes($ex, $exams[$i + 1] ?? null); ?>
                    <div class="card" x-show="sel === <?= $i ?>" <?= $i ? 'x-cloak' : '' ?>>
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-3">
                            <div>
                                <div class="font-semibold text-slate-800">Exam <?= e(format_date($ex['exam_date'])) ?>
                                    <?php if ($i === 0): ?><span class="badge-blue ml-1">Latest</span><?php endif; ?></div>
                                <div class="text-xs text-slate-500">Dr. <?= e($ex['doctor_name'] ?? '—') ?> · <?= e($ex['branch_name']) ?>
                                    · Fee <?= $ex['fee_status'] === 'waived' ? 'waived' : money($ex['fee_amount']) ?></div>
                            </div>
                            <div class="flex gap-2">
                                <a href="<?= url('/exams/' . (int) $ex['id'] . '/print') ?>" target="_blank" class="btn-primary btn-sm">Print</a>
                                <a href="<?= url('/exams/' . (int) $ex['id']) ?>" data-modal class="btn-light btn-sm">Details</a>
                            </div>
                        </div>
                        <div class="p-5">
                            <?php $exam = $ex; include BASE_DIR . '/app/Views/partials/rx_grid.php'; ?>
                            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                                <div><dt class="text-xs text-slate-500">Pupillary distance</dt><dd class="font-medium"><?= e(Rx::pdSummary($ex) ?: '—') ?></dd></div>
                                <div><dt class="text-xs text-slate-500">Recommendation</dt><dd class="font-medium"><?= e(Rx::RECOMMENDATIONS[$ex['recommendation']] ?? '—') ?></dd></div>
                                <div><dt class="text-xs text-slate-500">Remarks</dt><dd><?= e($ex['remarks'] ?: '—') ?></dd></div>
                            </dl>
                            <?php if (isset($exams[$i + 1])): ?>
                                <div class="mt-4 rounded-lg border <?= $diff ? 'border-amber-200 bg-amber-50' : 'border-slate-200 bg-slate-50' ?> px-4 py-3 text-sm">
                                    <div class="mb-1 text-xs font-semibold uppercase tracking-wide <?= $diff ? 'text-amber-800' : 'text-slate-500' ?>">
                                        Compared with previous exam (<?= e(format_date($exams[$i + 1]['exam_date'])) ?>)</div>
                                    <?php if ($diff): ?>
                                        <ul class="grid gap-x-6 gap-y-0.5 font-mono text-xs text-amber-900 sm:grid-cols-2">
                                            <?php foreach ($diff as $d): ?><li><?= e($d) ?></li><?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <div class="text-slate-600">No change in prescription.</div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Purchases -->
    <div x-show="tab === 'sales'" x-cloak class="card overflow-x-auto">
        <?php if (!$sales): ?>
            <p class="px-5 py-10 text-center text-sm text-slate-400">No purchases yet.</p>
        <?php else: ?>
            <table class="table">
                <thead><tr><th>Invoice</th><th>Date</th><th>Branch</th><th class="text-right">Total</th><th class="text-right">Paid</th><th class="text-right">Balance</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($sales as $s): ?>
                    <tr class="<?= $s['status'] === 'void' ? 'opacity-50' : '' ?>">
                        <td class="font-mono text-xs"><?= can('pos.use') ? '<a class="hover:text-brand-600" href="' . url('/sales/' . (int) $s['id']) . '">' . e($s['invoice_no']) . '</a>' : e($s['invoice_no']) ?></td>
                        <td><?= e(format_date($s['created_at'])) ?></td>
                        <td class="text-xs"><?= e($s['branch_name']) ?></td>
                        <td class="text-right tabular-nums"><?= money($s['total']) ?></td>
                        <td class="text-right tabular-nums"><?= money($s['paid']) ?></td>
                        <td class="text-right tabular-nums <?= $s['balance'] > 0 && $s['status'] !== 'void' ? 'font-medium text-red-600' : '' ?>"><?= money($s['balance']) ?></td>
                        <td><span class="<?= Sale::BADGES[$s['status']] ?? 'badge-gray' ?>"><?= e(Sale::STATUSES[$s['status']] ?? $s['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Job orders -->
    <div x-show="tab === 'jobs'" x-cloak class="card overflow-x-auto">
        <?php if (!$jobs): ?>
            <p class="px-5 py-10 text-center text-sm text-slate-400">No job orders yet.</p>
        <?php else: ?>
            <table class="table">
                <thead><tr><th>Job no</th><th>Created</th><th>Promised</th><th>Branch</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($jobs as $j): ?>
                    <tr>
                        <td class="font-mono text-xs"><?= can('joborders.view') ? '<a class="hover:text-brand-600" href="' . url('/job-orders/' . (int) $j['id']) . '">' . e($j['job_no']) . '</a>' : e($j['job_no']) ?></td>
                        <td><?= e(format_date($j['created_at'])) ?></td>
                        <td><?= e(format_date($j['promised_date'])) ?></td>
                        <td class="text-xs"><?= e($j['branch_name']) ?></td>
                        <td><span class="<?= J::BADGES[$j['status']] ?? 'badge-gray' ?>"><?= e(J::STATUSES[$j['status']] ?? $j['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
