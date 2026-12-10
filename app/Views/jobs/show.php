<?php
use App\Core\Auth;
use App\Models\Product;
use App\Services\JobOrderService as J;
use App\Services\Prescription as Rx;

$bal = (float) $job['sale_balance'];
$next = J::nextStatuses($job['status']);
$canUpdate = can('joborders.update');
$labels = ['in_workshop' => 'Start → In Workshop', 'ready' => 'Mark Ready', 'delivered' => 'Deliver to customer'];
$steps = ['pending', 'in_workshop', 'ready', 'delivered'];
$curIdx = array_search($job['status'], $steps, true);
?>
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div>
        <a href="<?= url('/job-orders') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Job orders</a>
        <h1 class="page-title mt-1 flex items-center gap-3"><span class="font-mono"><?= e($job['job_no']) ?></span>
            <span class="<?= J::BADGES[$job['status']] ?>"><?= e(J::STATUSES[$job['status']]) ?></span>
            <?php if ($job['overdue']): ?><span class="badge-red">Overdue</span><?php endif; ?></h1>
        <p class="text-sm text-slate-500"><?= e($job['branch_name']) ?> · created <?= e(format_datetime($job['created_at'])) ?> by <?= e($job['created_by_name'] ?? '—') ?>
            <?= $job['promised_date'] ? ' · promised <b>' . e(format_date($job['promised_date'])) . '</b>' : '' ?></p>
    </div>
    <a href="<?= url('/job-orders/' . (int) $job['id'] . '/card') ?>" target="_blank" class="btn-primary">Print job card</a>
</div>

<!-- Progress -->
<?php if ($job['status'] !== 'cancelled'): ?>
<div class="card card-body mb-6">
    <ol class="grid grid-cols-4 gap-2 text-center text-xs font-medium">
        <?php foreach ($steps as $i => $st): $done = $curIdx !== false && $i <= $curIdx; ?>
            <li>
                <div class="mx-auto mb-1 h-2 rounded-full <?= $done ? 'bg-brand-600' : 'bg-slate-200' ?>"></div>
                <span class="<?= $done ? 'text-brand-700' : 'text-slate-400' ?>"><?= e(J::STATUSES[$st]) ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
</div>
<?php endif; ?>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <div class="card">
            <div class="border-b border-slate-200 px-5 py-3"><h2 class="font-semibold text-slate-800">Prescription</h2></div>
            <div class="p-5">
                <?php if ($exam): ?>
                    <?php include BASE_DIR . '/app/Views/partials/rx_grid.php'; ?>
                    <p class="mt-3 text-sm text-slate-600"><?= e(Rx::pdSummary($exam)) ?><?= $exam['recommendation'] ? ' · ' . e(Rx::RECOMMENDATIONS[$exam['recommendation']] ?? '') : '' ?>
                        · <a class="text-brand-600 hover:underline" href="<?= url('/exams/' . (int) $exam['id']) ?>">Exam <?= e(format_date($exam['exam_date'])) ?></a></p>
                <?php else: ?>
                    <p class="text-sm text-slate-400">No prescription attached.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="border-b border-slate-200 px-5 py-3"><h2 class="font-semibold text-slate-800">Frame &amp; lenses</h2></div>
            <ul class="divide-y divide-slate-100">
                <?php foreach ($items as $it): $attrs = $it['attributes'] ? (json_decode($it['attributes'], true) ?: []) : []; ?>
                    <li class="flex items-start gap-3 px-5 py-3 text-sm">
                        <span class="<?= $it['item_role'] === 'frame' ? 'badge-blue' : ($it['item_role'] === 'lens' ? 'badge-purple' : 'badge-gray') ?> mt-0.5 w-14 justify-center"><?= e(ucfirst($it['item_role'])) ?></span>
                        <div>
                            <div class="font-medium text-slate-800"><?= e($it['item_name']) ?> <span class="text-slate-400">× <?= (int) $it['quantity'] ?></span></div>
                            <div class="text-xs text-slate-500"><?= e(implode(' · ', array_filter([$it['sku'], $it['brand'], $it['model'], $it['color'], $it['size'], Product::lensSummary($attrs)]))) ?></div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($job['notes']): ?><div class="border-t border-slate-200 px-5 py-3 text-sm"><span class="text-slate-500">Workshop notes:</span> <?= nl2br(e($job['notes'])) ?></div><?php endif; ?>
        </div>

        <div class="card">
            <div class="border-b border-slate-200 px-5 py-3"><h2 class="font-semibold text-slate-800">History</h2></div>
            <ol class="divide-y divide-slate-100 text-sm">
                <?php foreach ($logs as $l): ?>
                    <li class="flex flex-wrap items-center gap-x-3 gap-y-1 px-5 py-2.5">
                        <span class="w-36 text-xs text-slate-500"><?= e(format_datetime($l['created_at'])) ?></span>
                        <span><?= $l['from_status'] ? e(J::STATUSES[$l['from_status']] ?? $l['from_status']) . ' → ' : '' ?><b><?= e(J::STATUSES[$l['to_status']] ?? $l['to_status']) ?></b></span>
                        <span class="text-slate-500">by <?= e($l['user_name'] ?? '—') ?></span>
                        <?php if ($l['note']): ?><span class="text-slate-600">— <?= e($l['note']) ?></span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
            <?php if ($job['override_reason']): ?>
                <div class="border-t border-amber-200 bg-amber-50 px-5 py-2 text-sm text-amber-900">Delivered with balance (Admin override): <?= e($job['override_reason']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="space-y-6">
        <div class="card card-body text-sm">
            <a class="font-semibold text-slate-800 hover:text-brand-600" href="<?= customer_url((int) $job['customer_id']) ?>"><?= e($job['customer_name']) ?></a>
            <div class="text-xs text-slate-500"><?= e($job['customer_code']) ?> · <a href="tel:<?= e($job['customer_phone']) ?>"><?= e($job['customer_phone']) ?></a></div>
            <div class="mt-3 flex justify-between"><span class="text-slate-500">Invoice</span>
                <?= can('pos.use') ? '<a class="font-mono text-xs text-brand-600 hover:underline" href="' . url('/sales/' . (int) $job['sale_id']) . '">' . e($job['invoice_no']) . '</a>' : '<span class="font-mono text-xs">' . e($job['invoice_no']) . '</span>' ?></div>
            <div class="mt-1 flex justify-between"><span class="text-slate-500">Total / Paid</span><span class="tabular-nums"><?= money($job['sale_total']) ?> / <?= money($job['sale_paid']) ?></span></div>
            <div class="mt-1 flex justify-between text-base font-semibold"><span>Balance</span><span class="tabular-nums <?= $bal > 0 ? 'text-red-600' : 'text-emerald-600' ?>"><?= money($bal) ?></span></div>
        </div>

        <?php if ($canUpdate && $next): ?>
            <div class="card card-body space-y-3">
                <div class="text-sm font-semibold text-slate-800">Update status</div>
                <?php foreach ($next as $to): if ($to === 'cancelled') continue; ?>
                    <?php if ($to === 'delivered' && $bal > 0): ?>
                        <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
                            Customer owes <b><?= money($bal) ?></b>. Collect the balance before delivery.
                        </div>
                        <?php if (can('payments.receive') && Auth::branchId() === (int) $job['branch_id'] && $sale['status'] !== 'void'): $s = $sale; $returnTo = '/job-orders/' . (int) $job['id']; ?>
                            <div class="rounded-lg bg-slate-50 p-3"><?php include BASE_DIR . '/app/Views/payments/_form.php'; ?></div>
                        <?php endif; ?>
                        <?php if (Auth::isAdmin()): ?>
                            <form method="post" action="<?= url('/job-orders/' . (int) $job['id'] . '/status') ?>" class="space-y-2 rounded-lg border border-amber-200 bg-amber-50 p-3"
                                  data-confirm="Deliver with an unpaid balance of <?= e(money($bal)) ?>? This is recorded in the audit log.">
                                <?= csrf_field() ?><input type="hidden" name="to" value="delivered"><input type="hidden" name="override" value="1">
                                <div class="text-xs font-semibold text-amber-900">Admin override</div>
                                <input class="input !py-1.5 text-sm" name="note" required minlength="3" maxlength="255" placeholder="Reason for delivering with balance">
                                <button class="btn-light btn-sm w-full">Deliver anyway</button>
                            </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <form method="post" action="<?= url('/job-orders/' . (int) $job['id'] . '/status') ?>" class="space-y-2"
                              <?= $to === 'delivered' ? 'data-confirm="Hand the glasses to the customer and mark as delivered?"' : '' ?>>
                            <?= csrf_field() ?><input type="hidden" name="to" value="<?= $to ?>">
                            <?php if ($to === 'in_workshop' && $job['status'] === 'ready'): ?>
                                <input class="input !py-1.5 text-sm" name="note" maxlength="255" placeholder="Why back to workshop? (remake, adjust…)">
                                <button class="btn-light w-full">Back to workshop</button>
                            <?php else: ?>
                                <input class="input !py-1.5 text-sm" name="note" maxlength="255" placeholder="Note (optional)">
                                <button class="btn-primary w-full"><?= e($labels[$to]) ?></button>
                            <?php endif; ?>
                        </form>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if (in_array('cancelled', $next, true)): ?>
                    <form method="post" action="<?= url('/job-orders/' . (int) $job['id'] . '/status') ?>" class="space-y-2 border-t border-slate-200 pt-3"
                          data-confirm="Cancel job <?= e($job['job_no']) ?>? (The sale itself is not changed.)">
                        <?= csrf_field() ?><input type="hidden" name="to" value="cancelled">
                        <input class="input !py-1.5 text-sm" name="note" required minlength="3" maxlength="255" placeholder="Reason for cancelling">
                        <button class="btn-light btn-sm w-full text-red-600">Cancel job</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php elseif ($job['status'] === 'delivered'): ?>
            <div class="card card-body text-sm text-emerald-800">Delivered <?= e(format_datetime($job['delivered_at'])) ?> by <?= e($job['delivered_by_name'] ?? '—') ?>.</div>
        <?php endif; ?>
    </div>
</div>
