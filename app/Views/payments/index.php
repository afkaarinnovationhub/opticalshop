<?php use App\Core\Auth; ?>
<div class="mb-6">
    <h1 class="page-title">Receive balance</h1>
    <p class="text-sm text-slate-500">Find an open invoice by invoice number, customer phone, name or code. Each branch collects only its own invoices<?= Auth::branchId() ? '' : ' — choose a branch in the top bar to receive money' ?>.</p>
</div>

<form method="get" action="<?= url('/payments') ?>" class="card card-body mb-4 flex max-w-3xl gap-3">
    <input class="input" name="q" value="<?= e($q) ?>" placeholder="e.g. 0615551234 or MWO1-2026-000123" autofocus>
    <button class="btn-primary">Search</button>
</form>

<?php if ($q !== ''): ?>
    <?php if ($elsewhere > 0): ?>
        <div class="mb-3 max-w-3xl rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-900">
            This customer also owes <b><?= money($elsewhere) ?></b> at another branch. That balance can only be collected at that branch.
        </div>
    <?php endif; ?>
    <?php if (!$results): ?>
        <div class="card card-body max-w-3xl text-center text-sm text-slate-500">No open invoices found for “<?= e($q) ?>”. Fully paid invoices are in <a class="text-brand-600 hover:underline" href="<?= url('/sales', ['q' => $q, 'all_dates' => 1]) ?>">Sales</a>.</div>
    <?php endif; ?>
    <div class="max-w-4xl space-y-3">
        <?php foreach ($results as $s): ?>
            <div class="card">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3">
                    <div>
                        <a class="font-mono text-sm font-semibold text-slate-800 hover:text-brand-600" href="<?= url('/sales/' . (int) $s['id']) ?>"><?= e($s['invoice_no']) ?></a>
                        <span class="text-sm text-slate-500"> · <?= e(format_date($s['created_at'])) ?> · <?= e($s['branch_name']) ?></span>
                        <div class="text-sm"><?= e($s['customer_name'] ?? 'Walk-in') ?> <span class="text-slate-400"><?= e($s['customer_phone']) ?></span></div>
                    </div>
                    <div class="flex gap-6 text-right text-sm">
                        <div><div class="text-xs text-slate-500">Total</div><div class="tabular-nums"><?= money($s['total']) ?></div></div>
                        <div><div class="text-xs text-slate-500">Paid</div><div class="tabular-nums"><?= money($s['paid']) ?></div></div>
                        <div><div class="text-xs text-slate-500">Balance</div><div class="font-semibold tabular-nums text-red-600"><?= money($s['balance']) ?></div></div>
                    </div>
                </div>
                <div class="px-5 py-3">
                    <?php if (Auth::branchId()): include BASE_DIR . '/app/Views/payments/_form.php'; else: ?>
                        <p class="text-sm text-amber-700">Choose a branch in the top bar to receive money.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
