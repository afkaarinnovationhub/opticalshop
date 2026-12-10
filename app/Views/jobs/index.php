<?php
use App\Core\Auth;
use App\Services\JobOrderService as J;

$tabs = [
    ''          => ['Board', $counts['open']],
    'delivered' => ['Delivered', $counts['delivered']],
    'cancelled' => ['Cancelled', $counts['cancelled']],
    'all'       => ['All', null],
];
$forward = ['pending' => ['in_workshop', 'Start → Workshop'], 'in_workshop' => ['ready', 'Mark Ready'], 'ready' => ['delivered', 'Deliver']];
$colStyle = ['pending' => 'border-t-slate-400', 'in_workshop' => 'border-t-blue-500', 'ready' => 'border-t-violet-500'];
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Job orders</h1>
        <p class="text-sm text-slate-500">In-house lens cutting &amp; fitting<?= Auth::branchId() ? '' : ' · all branches' ?>.</p>
    </div>
    <form method="get" action="<?= url('/job-orders') ?>" class="flex gap-2">
        <?php if ($f['status']): ?><input type="hidden" name="status" value="<?= e($f['status']) ?>"><?php endif; ?>
        <input class="input" name="q" value="<?= e($f['q']) ?>" placeholder="Job no, invoice, customer, phone">
        <button class="btn-light">Search</button>
    </form>
</div>

<div class="mb-4 flex flex-wrap items-center gap-2">
    <?php foreach ($tabs as $k => [$label, $n]): $active = $f['status'] === $k && !$f['overdue']; ?>
        <a href="<?= url('/job-orders', array_filter(['status' => $k, 'q' => $f['q']])) ?>"
           class="rounded-full px-3 py-1.5 text-sm <?= $active ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' ?>">
            <?= e($label) ?><?= $n !== null ? ' <span class="opacity-70">' . (int) $n . '</span>' : '' ?></a>
    <?php endforeach; ?>
    <a href="<?= url('/job-orders', ['overdue' => 1]) ?>"
       class="rounded-full px-3 py-1.5 text-sm <?= $f['overdue'] ? 'bg-red-600 text-white' : 'border border-red-200 bg-red-50 text-red-700 hover:bg-red-100' ?>">
        Overdue <span class="opacity-80"><?= (int) $counts['overdue'] ?></span></a>
</div>

<?php if (isset($board)): ?>
    <div class="grid gap-4 lg:grid-cols-3">
        <?php foreach ($board as $status => $jobs): ?>
            <div class="rounded-xl border border-t-4 border-slate-200 bg-slate-50/70 <?= $colStyle[$status] ?>">
                <div class="flex items-center justify-between px-4 py-3">
                    <span class="font-semibold text-slate-800"><?= e(J::STATUSES[$status]) ?></span>
                    <span class="badge-gray"><?= count($jobs) ?></span>
                </div>
                <div class="space-y-3 px-3 pb-3">
                    <?php if (!$jobs): ?><p class="py-6 text-center text-sm text-slate-400">No jobs</p><?php endif; ?>
                    <?php foreach ($jobs as $j): $bal = (float) $j['sale_balance']; ?>
                        <div class="card p-3 <?= $j['overdue'] ? 'ring-2 ring-red-300' : '' ?>">
                            <div class="flex items-start justify-between gap-2">
                                <a href="<?= url('/job-orders/' . (int) $j['id']) ?>" class="font-mono text-xs font-semibold text-slate-800 hover:text-brand-600"><?= e($j['job_no']) ?></a>
                                <?php if ($j['promised_date']): ?>
                                    <span class="text-xs <?= $j['overdue'] ? 'font-semibold text-red-600' : 'text-slate-500' ?>"><?= $j['overdue'] ? 'Overdue · ' : 'Due ' ?><?= e(format_date($j['promised_date'], 'd M')) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="mt-1 text-sm font-medium text-slate-800"><?= e($j['customer_name']) ?></div>
                            <div class="text-xs text-slate-500"><?= e($j['customer_phone']) ?><?= Auth::branchId() ? '' : ' · ' . e($j['branch_name']) ?></div>
                            <?php if ($j['notes']): ?><div class="mt-1 line-clamp-2 text-xs text-slate-500"><?= e($j['notes']) ?></div><?php endif; ?>
                            <div class="mt-2 flex items-center justify-between gap-2">
                                <?= $bal > 0 ? '<span class="badge-red">Owes ' . money($bal) . '</span>' : '<span class="badge-green">Paid</span>' ?>
                                <?php if (can('joborders.update')): [$to, $label] = $forward[$status]; ?>
                                    <?php if ($to === 'delivered' && $bal > 0): ?>
                                        <a href="<?= url('/job-orders/' . (int) $j['id']) ?>" class="btn-light btn-sm">Collect &amp; deliver</a>
                                    <?php else: ?>
                                        <form method="post" action="<?= url('/job-orders/' . (int) $j['id'] . '/status') ?>">
                                            <?= csrf_field() ?><input type="hidden" name="to" value="<?= $to ?>">
                                            <button class="btn-primary btn-sm"><?= e($label) ?></button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Job</th><th>Customer</th><th>Created</th><th>Promised</th><th>Status</th><th class="text-right">Balance</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="6" class="py-10 text-center text-slate-400">No job orders found.</td></tr><?php endif; ?>
            <?php foreach ($rows as $j): ?>
                <tr>
                    <td><a class="font-mono text-xs font-semibold hover:text-brand-600" href="<?= url('/job-orders/' . (int) $j['id']) ?>"><?= e($j['job_no']) ?></a>
                        <div class="font-mono text-xs text-slate-400"><?= e($j['invoice_no']) ?></div></td>
                    <td><?= e($j['customer_name']) ?><div class="text-xs text-slate-400"><?= e($j['customer_phone']) ?></div></td>
                    <td class="text-xs text-slate-500"><?= e(format_date($j['created_at'])) ?></td>
                    <td class="text-xs <?= $j['overdue'] ? 'font-semibold text-red-600' : '' ?>"><?= e(format_date($j['promised_date'])) ?></td>
                    <td><span class="<?= J::BADGES[$j['status']] ?>"><?= e(J::STATUSES[$j['status']]) ?></span></td>
                    <td class="text-right tabular-nums <?= $j['sale_balance'] > 0 ? 'text-red-600' : '' ?>"><?= money($j['sale_balance']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php include BASE_DIR . '/app/Views/partials/pagination.php'; ?>
    </div>
<?php endif; ?>
