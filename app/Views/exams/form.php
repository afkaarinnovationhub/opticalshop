<?php
use App\Core\Auth;
use App\Core\Session;
use App\Models\Customer;
use App\Services\Prescription as Rx;

$isEdit = $exam !== null;
$c = $customer;
$age = customer_age($c);
$errors = Session::getFlash('errors', []);
$hasOld = (bool) Session::getFlash('old');

/** Current value of a field: old input after an error, else saved exam value. */
$val = function (string $k) use ($exam, $hasOld) {
    if ($hasOld) {
        return (string) old($k, '');
    }
    if (!$exam) {
        return '';
    }
    if (preg_match('/_(sph|cyl|add)$/', $k)) {
        return Rx::input($exam[$k]);
    }
    if ($exam[$k] === null) {
        return '';
    }
    return in_array($k, ['ipd', 'pd_right', 'pd_left'], true) ? rtrim(rtrim((string) $exam[$k], '0'), '.') : (string) $exam[$k];
};
$other = fn (string $k, $d = '') => old($k, $exam[$k] ?? $d);

$action = $isEdit ? url('/exams/' . (int) $exam['id']) : url('/exams');
$cellCls = fn (string $k) => 'w-full rounded-md border px-2 py-1.5 text-center font-mono text-sm tabular-nums focus:outline-none focus:ring-2 focus:ring-brand-500/30 '
    . (isset($errors[$k]) ? 'border-red-400 bg-red-50' : 'border-slate-300 focus:border-brand-500');

// Previous exam values for the "Copy previous" button
$prevJson = '{}';
if (!empty($previous)) {
    $p = [];
    foreach (Rx::fields() as $k) {
        $p[$k] = preg_match('/_(sph|cyl|add)$/', $k) ? Rx::input($previous[$k]) : ($previous[$k] === null ? '' : rtrim(rtrim((string) $previous[$k], '0'), '.'));
        if (str_ends_with($k, '_axis') || str_ends_with($k, '_va')) {
            $p[$k] = (string) ($previous[$k] ?? '');
        }
    }
    $prevJson = json_encode($p);
}
?>
<div class="mb-6">
    <a href="<?= $isEdit ? url('/exams/' . (int) $exam['id']) : customer_url((int) $c['id']) ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; <?= $isEdit ? 'Exam' : e($c['full_name']) ?></a>
    <h1 class="page-title mt-1"><?= $isEdit ? 'Edit eye exam' : 'New eye exam' ?></h1>
</div>

<form method="post" action="<?= $action ?>" class="space-y-6" data-enter-next id="exam-form" data-previous='<?= e($prevJson) ?>'>
    <?= csrf_field() ?>
    <input type="hidden" name="customer_id" value="<?= (int) $c['id'] ?>">

    <!-- Patient -->
    <div class="card card-body flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-brand-100 text-lg font-semibold text-brand-700"><?= e(mb_strtoupper(mb_substr($c['full_name'], 0, 1))) ?></div>
            <div>
                <div class="font-semibold text-slate-800"><?= e($c['full_name']) ?> <span class="font-mono text-xs text-slate-400"><?= e($c['customer_code']) ?></span></div>
                <div class="text-sm text-slate-500"><?= e(implode(' · ', array_filter([$c['phone'], Customer::GENDERS[$c['gender']] ?? null, $age !== null ? $age . ' yrs' : null]))) ?></div>
            </div>
        </div>
        <?php if (!empty($previous)): ?>
            <div class="text-right text-sm">
                <div class="text-slate-500">Previous exam <?= e(format_date($previous['exam_date'])) ?></div>
                <div class="font-mono text-xs text-slate-700"><?= e(Rx::summary($previous)) ?></div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Prescription grid -->
    <div class="card">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-3">
            <div>
                <h2 class="font-semibold text-slate-800">Prescription</h2>
                <p class="text-xs text-slate-500">Type −1.25, +2, 0 or PL. Enter / Tab moves to the next box. Fill distance, near, or both.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <?php if (!empty($previous)): ?>
                    <button type="button" class="btn-light btn-sm" data-rx="previous" tabindex="-1">Copy previous exam</button>
                <?php endif; ?>
                <button type="button" class="btn-light btn-sm" data-rx="copy-right" tabindex="-1">Copy Right → Left</button>
                <button type="button" class="btn-light btn-sm" data-rx="near" tabindex="-1" title="Near SPH = Distance SPH + ADD, same CYL/AXIS">Near = Distance + ADD</button>
            </div>
        </div>

        <?php if ($errors): ?>
            <?php $rxErrors = array_filter($errors, fn ($k) => preg_match('/^(od|os)_|^rx$|^ipd$|^pd_/', $k), ARRAY_FILTER_USE_KEY); ?>
            <?php if ($rxErrors): ?>
                <ul class="mx-5 mt-4 list-disc space-y-0.5 rounded-lg border border-red-200 bg-red-50 py-2 pl-8 pr-3 text-sm text-red-700">
                    <?php foreach ($rxErrors as $k => $msg):
                        $where = preg_match('/^(od|os)_(dv|nv)?_?/', $k, $m) ? (($m[1] === 'od' ? 'Right' : 'Left') . (isset($m[2]) && $m[2] ? ' ' . strtoupper($m[2]) : '') . ': ') : ''; ?>
                        <li><?= e($where . $msg) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php endif; ?>

        <div class="grid gap-6 p-5 lg:grid-cols-2">
            <?php foreach (Rx::EYES as $eye => $eyeLabel): ?>
                <div class="rounded-xl border border-slate-200 p-4">
                    <div class="mb-3 flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full <?= $eye === 'od' ? 'bg-brand-600' : 'bg-emerald-600' ?> text-xs font-bold text-white"><?= $eye === 'od' ? 'R' : 'L' ?></span>
                        <span class="font-semibold text-slate-800"><?= e($eyeLabel) ?></span>
                    </div>
                    <table class="w-full">
                        <thead>
                        <tr class="text-[11px] uppercase tracking-wide text-slate-500">
                            <th class="w-16"></th><th class="pb-1 font-medium">SPH</th><th class="pb-1 font-medium">CYL</th><th class="pb-1 font-medium">AXIS</th><th class="pb-1 font-medium">VA</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach (Rx::ROWS as $row => $rowLabel): $p = "{$eye}_{$row}_"; ?>
                            <tr>
                                <th class="pr-2 text-left text-xs font-semibold text-slate-600"><?= $row === 'dv' ? 'DV' : 'NV' ?></th>
                                <td class="p-1"><input class="<?= $cellCls($p . 'sph') ?>" name="<?= $p ?>sph" value="<?= e($val($p . 'sph')) ?>" data-power autocomplete="off" aria-label="<?= e("$eyeLabel $rowLabel SPH") ?>" <?= (!$isEdit && $eye === 'od' && $row === 'dv') ? 'autofocus' : '' ?>></td>
                                <td class="p-1"><input class="<?= $cellCls($p . 'cyl') ?>" name="<?= $p ?>cyl" value="<?= e($val($p . 'cyl')) ?>" data-power autocomplete="off" aria-label="<?= e("$eyeLabel $rowLabel CYL") ?>"></td>
                                <td class="p-1"><input class="<?= $cellCls($p . 'axis') ?>" name="<?= $p ?>axis" value="<?= e($val($p . 'axis')) ?>" inputmode="numeric" maxlength="3" autocomplete="off" aria-label="<?= e("$eyeLabel $rowLabel AXIS") ?>"></td>
                                <td class="p-1"><input class="<?= $cellCls($p . 'va') ?>" name="<?= $p ?>va" value="<?= e($val($p . 'va')) ?>" maxlength="10" autocomplete="off" placeholder="6/6" aria-label="<?= e("$eyeLabel $rowLabel VA") ?>"></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr>
                            <th class="pr-2 text-left text-xs font-semibold text-slate-600">ADD</th>
                            <td class="p-1"><input class="<?= $cellCls("{$eye}_add") ?>" name="<?= $eye ?>_add" value="<?= e($val("{$eye}_add")) ?>" data-power data-add autocomplete="off" placeholder="+0.75…+3.50" aria-label="<?= e("$eyeLabel ADD") ?>"></td>
                            <td colspan="3"></td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="grid gap-5 border-t border-slate-200 p-5 sm:grid-cols-3">
            <div>
                <label class="label" for="ipd">IPD (mm)</label>
                <input class="<?= input_class('ipd') ?>" id="ipd" name="ipd" value="<?= e($val('ipd')) ?>" inputmode="decimal" placeholder="50–80">
            </div>
            <div>
                <label class="label" for="pd_right">or Mono PD — Right</label>
                <input class="<?= input_class('pd_right') ?>" id="pd_right" name="pd_right" value="<?= e($val('pd_right')) ?>" inputmode="decimal" placeholder="mm">
            </div>
            <div>
                <label class="label" for="pd_left">Mono PD — Left</label>
                <input class="<?= input_class('pd_left') ?>" id="pd_left" name="pd_left" value="<?= e($val('pd_left')) ?>" inputmode="decimal" placeholder="mm">
            </div>
        </div>
    </div>

    <!-- Details -->
    <div class="card card-body grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label class="label" for="recommendation">Recommendation</label>
            <select class="<?= input_class('recommendation') ?>" id="recommendation" name="recommendation">
                <option value="">—</option>
                <?php foreach (Rx::RECOMMENDATIONS as $k => $label): ?>
                    <option value="<?= e($k) ?>" <?= $other('recommendation') === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error('recommendation') ?>
        </div>
        <div>
            <label class="label" for="exam_date">Exam date</label>
            <input class="<?= input_class('exam_date') ?>" type="date" id="exam_date" name="exam_date" max="<?= date('Y-m-d') ?>" value="<?= e($other('exam_date', date('Y-m-d'))) ?>">
            <?= field_error('exam_date') ?>
        </div>
        <div>
            <label class="label" for="doctor_id">Doctor</label>
            <?php if (Auth::role() === 'doctor'): ?>
                <div class="input bg-slate-50"><?= e($isEdit ? ($exam['doctor_name'] ?? '—') : Auth::user()['full_name']) ?></div>
            <?php else: ?>
                <select class="<?= input_class('doctor_id') ?>" id="doctor_id" name="doctor_id">
                    <option value="">— choose —</option>
                    <?php foreach ($doctors as $id => $name): ?>
                        <option value="<?= (int) $id ?>" <?= (int) $other('doctor_id', Auth::id()) === (int) $id ? 'selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('doctor_id') ?>
            <?php endif; ?>
        </div>
        <div>
            <span class="label">Exam fee (<?= money($examFee) ?>)</span>
            <?php $fee = $other('fee_status', 'charged'); $locked = $isEdit && $exam['fee_sale_id']; ?>
            <div class="flex flex-col gap-1.5 pt-1 text-sm">
                <label class="inline-flex items-center gap-2"><input type="radio" name="fee_status" value="charged" <?= $fee === 'charged' ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>> Charged</label>
                <label class="inline-flex items-center gap-2"><input type="radio" name="fee_status" value="waived" <?= $fee === 'waived' ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>> Waived (customer bought glasses)</label>
            </div>
            <?php if ($locked): ?><p class="hint">Already billed in POS.</p><?php endif; ?>
            <?= field_error('fee_status') ?>
        </div>
        <div class="sm:col-span-2 lg:col-span-4">
            <label class="label" for="remarks">Remarks</label>
            <textarea class="<?= input_class('remarks') ?>" id="remarks" name="remarks" rows="2" maxlength="2000"><?= e($other('remarks')) ?></textarea>
            <?= field_error('remarks') ?>
        </div>
    </div>

    <div class="flex justify-end gap-2">
        <button class="btn-primary order-last"><?= $isEdit ? 'Save changes' : 'Save exam' ?></button>
        <a href="<?= $isEdit ? url('/exams/' . (int) $exam['id']) : customer_url((int) $c['id']) ?>" class="btn-light" data-modal-close>Cancel</a>
    </div>
</form>
<script defer src="<?= asset('assets/js/rx.js') ?>"></script>
