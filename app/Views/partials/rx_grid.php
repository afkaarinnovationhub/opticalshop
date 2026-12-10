<?php
/**
 * Read-only prescription grid (Right / Left × DV / NV + ADD).
 * Expects $exam. Rows without data are hidden.
 */
use App\Services\Prescription as Rx;

$rows = array_filter(Rx::ROWS, fn ($k) => Rx::rowHasData($exam, $k), ARRAY_FILTER_USE_KEY);
$cell = 'px-3 py-2 text-center font-mono text-sm tabular-nums';
?>
<div class="overflow-x-auto">
<table class="w-full min-w-[36rem] border-collapse text-sm">
    <thead>
    <tr class="text-xs uppercase tracking-wide text-slate-500">
        <th class="w-28"></th>
        <?php foreach (Rx::EYES as $eyeLabel): ?>
            <th colspan="4" class="border-b-2 border-slate-200 px-3 pb-1 text-center font-semibold text-slate-700"><?= e($eyeLabel) ?></th>
        <?php endforeach; ?>
    </tr>
    <tr class="text-[11px] uppercase tracking-wide text-slate-400">
        <th></th>
        <?php foreach (Rx::EYES as $_): foreach (['SPH', 'CYL', 'AXIS', 'VA'] as $h): ?>
            <th class="px-3 py-1 text-center font-medium"><?= $h ?></th>
        <?php endforeach; endforeach; ?>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $row => $rowLabel): ?>
        <tr class="border-t border-slate-100">
            <th class="px-3 py-2 text-left text-xs font-semibold text-slate-600"><?= e($rowLabel) ?></th>
            <?php foreach (array_keys(Rx::EYES) as $eye): $p = "{$eye}_{$row}_"; ?>
                <td class="<?= $cell ?>"><?= e(Rx::show($exam[$p . 'sph'])) ?></td>
                <td class="<?= $cell ?>"><?= e(Rx::show($exam[$p . 'cyl'])) ?></td>
                <td class="<?= $cell ?>"><?= e(Rx::axis($exam[$p . 'axis'])) ?></td>
                <td class="<?= $cell ?> text-slate-500"><?= e($exam[$p . 'va']) ?></td>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
    <?php if (Rx::hasAdd($exam)): ?>
        <tr class="border-t border-slate-100">
            <th class="px-3 py-2 text-left text-xs font-semibold text-slate-600">ADD</th>
            <?php foreach (array_keys(Rx::EYES) as $eye): ?>
                <td colspan="4" class="<?= $cell ?>"><?= e(Rx::show($exam["{$eye}_add"])) ?></td>
            <?php endforeach; ?>
        </tr>
    <?php endif; ?>
    </tbody>
</table>
</div>
