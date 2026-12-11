<?php
use App\Core\Auth;

$branchId = Auth::branchId();
$allBranches = $branchId === null;
?>
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="page-title">Receive balance</h1>
        <p class="mt-1 text-sm text-slate-500">Customers who still owe money, oldest first. Each branch collects only its own invoices.</p>
    </div>
</div>

<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <div class="card card-body">
        <div class="text-sm text-slate-500">Total owed</div>
        <div class="mt-1 text-2xl font-semibold tabular-nums text-red-600"><?= money($summary['balance']) ?></div>
        <div class="mt-1 text-xs text-slate-400"><?= $allBranches ? 'All branches' : 'This branch' ?><?= $q !== '' ? ' · matching your search' : '' ?></div>
    </div>
    <div class="card card-body">
        <div class="text-sm text-slate-500">Customers</div>
        <div class="mt-1 text-2xl font-semibold tabular-nums text-slate-900"><?= (int) $summary['customers'] ?></div>
        <div class="mt-1 text-xs text-slate-400">with an open balance</div>
    </div>
    <div class="card card-body">
        <div class="text-sm text-slate-500">Open invoices</div>
        <div class="mt-1 text-2xl font-semibold tabular-nums text-slate-900"><?= (int) $summary['invoices'] ?></div>
        <div class="mt-1 text-xs text-slate-400">partly paid or unpaid</div>
    </div>
</div>

<?php if ($allBranches): ?>
    <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        You are viewing all branches. Choose a branch in the top bar to receive money.
    </div>
<?php endif; ?>
<?php if ($elsewhere > 0): ?>
    <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        This customer also owes <b><?= money($elsewhere) ?></b> at another branch. That balance can only be collected at that branch.
    </div>
<?php endif; ?>

<div class="card overflow-hidden">
    <form method="get" action="<?= url('/payments') ?>" class="flex flex-wrap items-center gap-3 border-b border-slate-200 p-4">
        <div class="relative min-w-[16rem] flex-1">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
            <input class="input pl-9" name="q" value="<?= e($q) ?>" placeholder="Search by name, phone, customer code or invoice no…" autofocus>
        </div>
        <button class="btn-primary">Search</button>
        <?php if ($q !== ''): ?><a href="<?= url('/payments') ?>" class="btn-light">Clear</a><?php endif; ?>
    </form>

    <?php if (!$rows): ?>
        <div class="px-6 py-14 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </div>
            <?php if ($q !== ''): ?>
                <p class="mt-3 font-medium text-slate-900">No open balance found for “<?= e($q) ?>”</p>
                <p class="mt-1 text-sm text-slate-500">Fully paid invoices are in <a class="font-medium text-slate-900 underline underline-offset-2" href="<?= url('/sales', ['q' => $q, 'all_dates' => 1]) ?>">Sales</a>.</p>
            <?php else: ?>
                <p class="mt-3 font-medium text-slate-900">Nobody owes money</p>
                <p class="mt-1 text-sm text-slate-500">All invoices<?= $allBranches ? '' : ' in this branch' ?> are fully paid.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                <tr>
                    <th>Customer</th>
                    <th>Invoice</th>
                    <?php if ($allBranches): ?><th>Branch</th><?php endif; ?>
                    <th>Date</th>
                    <th class="!text-right">Total</th>
                    <th class="!text-right">Paid</th>
                    <th class="!text-right">Balance</th>
                    <th class="w-px"></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $s):
                    $days = (int) $s['days_open']; ?>
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-semibold text-slate-700">
                                    <?= e(mb_strtoupper(mb_substr((string) ($s['customer_name'] ?? '?'), 0, 1))) ?>
                                </span>
                                <div class="min-w-0">
                                    <div class="truncate font-medium text-slate-900"><?= e($s['customer_name'] ?? 'Walk-in') ?></div>
                                    <div class="text-xs text-slate-500"><?= e($s['customer_code'] ?? '') ?><?= $s['customer_phone'] ? ' · ' . e($s['customer_phone']) : '' ?></div>
                                </div>
                            </div>
                        </td>
                        <td><a class="font-mono text-[13px] text-slate-700 hover:text-slate-950 hover:underline" href="<?= url('/sales/' . (int) $s['id']) ?>"><?= e($s['invoice_no']) ?></a></td>
                        <?php if ($allBranches): ?><td class="text-slate-500"><?= e($s['branch_name']) ?></td><?php endif; ?>
                        <td>
                            <div class="text-slate-700"><?= e(format_date($s['created_at'])) ?></div>
                            <div class="text-xs <?= $days > 30 ? 'text-red-600' : 'text-slate-400' ?>"><?= $days === 0 ? 'Today' : ($days === 1 ? '1 day ago' : $days . ' days ago') ?></div>
                        </td>
                        <td class="text-right tabular-nums"><?= money($s['total']) ?></td>
                        <td class="text-right tabular-nums text-slate-500"><?= money($s['paid']) ?></td>
                        <td class="text-right font-semibold tabular-nums text-red-600"><?= money($s['balance']) ?></td>
                        <td class="text-right">
                            <?php if ($branchId === (int) $s['branch_id']): ?>
                                <a href="<?= url('/payments/' . (int) $s['id']) ?>" data-modal class="btn-primary btn-sm whitespace-nowrap">Receive payment</a>
                            <?php else: ?>
                                <span class="whitespace-nowrap text-xs text-slate-400" title="Choose this branch in the top bar to collect">Other branch</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($rows) >= 300): ?>
            <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">Showing the 300 oldest open invoices. Search to find a specific customer.</p>
        <?php endif; ?>
    <?php endif; ?>
</div>
