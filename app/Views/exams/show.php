<?php
use App\Models\Customer;
use App\Services\Prescription as Rx;

$age = customer_age(['date_of_birth' => $exam['date_of_birth'], 'age' => $exam['age'], 'created_at' => $exam['customer_created_at']]);
?>
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div>
        <a href="<?= customer_url((int) $exam['customer_id']) ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; <?= e($exam['customer_name']) ?></a>
        <h1 class="page-title mt-1">Eye exam · <?= e(format_date($exam['exam_date'])) ?></h1>
        <p class="text-sm text-slate-500">Dr. <?= e($exam['doctor_name'] ?? '—') ?> · <?= e($exam['branch_name']) ?></p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="<?= url('/exams/' . (int) $exam['id'] . '/print') ?>" target="_blank" class="btn-primary">Print prescription (A5)</a>
        <a href="<?= url('/exams/' . (int) $exam['id'] . '/print', ['size' => 'a4']) ?>" target="_blank" class="btn-light">A4</a>
        <?php if ($canEdit): ?>
            <a href="<?= url('/exams/' . (int) $exam['id'] . '/edit') ?>" class="btn-light">Edit</a>
        <?php endif; ?>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <div class="border-b border-slate-200 px-5 py-3"><h2 class="font-semibold text-slate-800">Prescription</h2></div>
        <div class="p-5">
            <?php include BASE_DIR . '/app/Views/partials/rx_grid.php'; ?>
            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Pupillary distance</dt><dd class="font-medium"><?= e(Rx::pdSummary($exam) ?: '—') ?></dd></div>
                <div><dt class="text-slate-500">Recommendation</dt><dd class="font-medium"><?= e(Rx::RECOMMENDATIONS[$exam['recommendation']] ?? '—') ?></dd></div>
            </dl>
            <?php if ($exam['remarks']): ?>
                <div class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-700 whitespace-pre-line"><?= e($exam['remarks']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="space-y-6">
        <div class="card card-body text-sm">
            <div class="font-semibold text-slate-800"><a class="hover:text-brand-600" href="<?= customer_url((int) $exam['customer_id']) ?>"><?= e($exam['customer_name']) ?></a></div>
            <div class="font-mono text-xs text-slate-400"><?= e($exam['customer_code']) ?></div>
            <div class="mt-2 text-slate-600"><?= e(implode(' · ', array_filter([$exam['customer_phone'], Customer::GENDERS[$exam['gender']] ?? null, $age !== null ? $age . ' yrs' : null]))) ?></div>
        </div>
        <div class="card card-body text-sm">
            <div class="text-slate-500">Exam fee</div>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-lg font-semibold text-slate-800"><?= money($exam['fee_amount']) ?></span>
                <?= $exam['fee_status'] === 'waived' ? '<span class="badge-gray">Waived</span>' : '<span class="badge-yellow">Charged</span>' ?>
            </div>
            <?php if ($exam['fee_status'] === 'charged'): ?>
                <p class="mt-1 text-xs text-slate-400"><?php if ($exam['fee_sale_id']): ?>Billed on <a class="text-brand-600 hover:underline" href="<?= url('/sales/' . (int) $exam['fee_sale_id']) ?>">invoice</a>.<?php elseif (can('pos.use')): ?><a class="text-brand-600 hover:underline" href="<?= url('/pos', ['customer_id' => (int) $exam['customer_id'], 'exam_id' => (int) $exam['id']]) ?>">Collect at POS &rarr;</a><?php else: ?>To be collected at the POS.<?php endif; ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
