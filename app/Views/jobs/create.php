<?php
use App\Services\JobOrderService as J;
use App\Services\Prescription as Rx;
?>
<div class="mb-6">
    <a href="<?= url('/sales/' . (int) $sale['id']) ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; <?= e($sale['invoice_no']) ?></a>
    <h1 class="page-title mt-1">New job order</h1>
    <p class="text-sm text-slate-500">For <?= e($sale['customer_name'] ?? 'Walk-in') ?> · invoice <?= e($sale['invoice_no']) ?></p>
</div>

<?php if ($jobs): ?>
    <div class="mb-4 max-w-3xl rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        This sale already has job order(s):
        <?php foreach ($jobs as $j): ?><a class="font-mono text-brand-700 hover:underline" href="<?= url('/job-orders/' . (int) $j['id']) ?>"><?= e($j['job_no']) ?></a> (<?= e(J::STATUSES[$j['status']]) ?>) <?php endforeach; ?>.
        Create another only for a second pair of glasses.
    </div>
<?php endif; ?>

<?php if (!$sale['customer_id']): ?>
    <div class="card card-body max-w-3xl text-sm text-red-700">A job order needs a customer. This was a walk-in sale.</div>
<?php elseif (!$exams): ?>
    <div class="card card-body max-w-3xl text-sm text-red-700">This customer has no eye exam. Record the prescription first (Eye Exams), then create the job.</div>
<?php else: ?>
<form method="post" action="<?= url('/sales/' . (int) $sale['id'] . '/job') ?>" class="card max-w-3xl">
    <?= csrf_field() ?>
    <div class="card-body space-y-5">
        <div>
            <label class="label" for="exam_id">Prescription *</label>
            <select class="input" id="exam_id" name="exam_id" required>
                <?php foreach ($exams as $ex): ?>
                    <option value="<?= (int) $ex['id'] ?>" <?= (int) $sale['exam_id'] === (int) $ex['id'] ? 'selected' : '' ?>><?= e(format_date($ex['exam_date'])) ?> — <?= e(Rx::summary($ex)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <span class="label">Items for the workshop</span>
            <div class="overflow-hidden rounded-lg border border-slate-200">
                <table class="table">
                    <thead><tr><th>Item</th><th>Qty</th><th class="w-40">Role</th></tr></thead>
                    <tbody>
                    <?php foreach ($lines as $l): $guess = J::guessRole($l['category_name'], (bool) $l['is_lens']); ?>
                        <tr>
                            <td><?= e($l['item_name']) ?><div class="text-xs text-slate-400"><?= e($l['category_name']) ?></div></td>
                            <td><?= (int) $l['quantity'] ?></td>
                            <td><select class="input !py-1.5" name="role[<?= (int) $l['id'] ?>]">
                                <option value="">— not in job —</option>
                                <?php foreach (['frame' => 'Frame', 'lens' => 'Lens', 'other' => 'Other'] as $k => $label): ?>
                                    <option value="<?= $k ?>" <?= $guess === $k && $guess !== 'other' ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label class="label" for="promised_date">Promised date</label>
                <input class="input" type="date" id="promised_date" name="promised_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+2 days')) ?>">
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="notes">Workshop notes</label>
                <input class="input" id="notes" name="notes" maxlength="500" placeholder="Fitting height, frame type, special instructions…">
            </div>
        </div>
    </div>
    <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
        <a href="<?= url('/sales/' . (int) $sale['id']) ?>" class="btn-light">Cancel</a>
        <button class="btn-primary">Create job order</button>
    </div>
</form>
<?php endif; ?>
