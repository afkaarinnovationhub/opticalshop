<?php
/** Workshop job card (A5). Self-contained CSS - no prices on purpose. */
use App\Models\Product;
use App\Services\Prescription as Rx;

$rows = $exam ? array_filter(Rx::ROWS, fn ($k) => Rx::rowHasData($exam, $k), ARRAY_FILTER_USE_KEY) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($job['job_no']) ?> · Job card</title>
<style>
    @page { size: A5 portrait; margin: 8mm; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e2e8f0; font-family: "Segoe UI", system-ui, Arial, sans-serif; color: #0f172a; font-size: 9.5pt; }
    .sheet { width: 148mm; min-height: 210mm; margin: 16px auto; padding: 8mm; background: #fff; box-shadow: 0 4px 24px rgba(15,23,42,.15); }
    .head { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 3px solid #0f172a; padding-bottom: 6px; }
    .head .t { font-size: 8pt; letter-spacing: .2em; text-transform: uppercase; color: #64748b; }
    .jobno { font-family: Consolas, monospace; font-size: 17pt; font-weight: 800; }
    .due { text-align: right; }
    .due .d { font-size: 14pt; font-weight: 800; }
    .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 14px; margin: 8px 0; }
    .lbl { font-size: 7pt; text-transform: uppercase; letter-spacing: .1em; color: #64748b; display: block; }
    .val { font-weight: 600; }
    h3 { font-size: 8pt; letter-spacing: .16em; text-transform: uppercase; margin: 12px 0 4px; color: #1d4ed8; }
    table.rx { width: 100%; border-collapse: collapse; font-variant-numeric: tabular-nums; }
    table.rx th, table.rx td { border: 1px solid #cbd5e1; padding: 5px 3px; text-align: center; }
    table.rx thead th { background: #f1f5f9; font-size: 7.5pt; }
    table.rx td { font-family: Consolas, monospace; font-weight: 700; font-size: 10.5pt; }
    table.rx tbody th { text-align: left; font-size: 7.5pt; text-transform: uppercase; }
    .items { border: 1px solid #cbd5e1; border-radius: 6px; }
    .items div { padding: 5px 8px; border-bottom: 1px solid #e2e8f0; }
    .items div:last-child { border-bottom: 0; }
    .role { display: inline-block; width: 44px; font-size: 7pt; font-weight: 700; text-transform: uppercase; color: #fff; background: #1d4ed8; border-radius: 3px; text-align: center; margin-right: 6px; }
    .role.lens { background: #7c3aed; } .role.other { background: #64748b; }
    .sub { color: #64748b; font-size: 8pt; margin-left: 50px; }
    .notes { border: 2px dashed #94a3b8; padding: 6px 8px; min-height: 16mm; white-space: pre-line; }
    .checks { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 14px; margin-top: 6px; }
    .checks span::before { content: ""; display: inline-block; width: 11px; height: 11px; border: 1.5px solid #0f172a; margin-right: 6px; vertical-align: -1px; }
    .sign { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 16px; font-size: 8pt; color: #64748b; }
    .sign div { border-top: 1px solid #0f172a; padding-top: 3px; }
    .toolbar { position: sticky; top: 0; display: flex; gap: 8px; justify-content: center; padding: 10px; background: #0f172a; }
    .toolbar a, .toolbar button { font: 500 13px system-ui, sans-serif; padding: 7px 14px; border-radius: 8px; border: 0; cursor: pointer; text-decoration: none; background: #334155; color: #fff; }
    .toolbar .primary { background: #1d4ed8; }
    @media print { body { background: #fff; } .toolbar { display: none; } .sheet { margin: 0; width: auto; min-height: auto; padding: 0; box-shadow: none; } * { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
</style>
</head>
<body>
<div class="toolbar">
    <button class="primary" onclick="window.print()">Print</button>
    <a href="<?= url('/job-orders/' . (int) $job['id']) ?>">Back to job</a>
</div>
<div class="sheet">
    <div class="head">
        <div>
            <div class="t">Workshop job card · <?= e($branch['name']) ?></div>
            <div class="jobno"><?= e($job['job_no']) ?></div>
        </div>
        <div class="due">
            <div class="t">Promised</div>
            <div class="d"><?= $job['promised_date'] ? e(format_date($job['promised_date'], 'D d M')) : '—' ?></div>
        </div>
    </div>

    <div class="grid2">
        <div><span class="lbl">Customer</span><span class="val"><?= e($job['customer_name']) ?></span></div>
        <div><span class="lbl">Phone</span><span class="val"><?= e($job['customer_phone']) ?></span></div>
        <div><span class="lbl">Invoice</span><span class="val"><?= e($job['invoice_no']) ?></span></div>
        <div><span class="lbl">Received</span><span class="val"><?= e(format_datetime($job['created_at'])) ?></span></div>
    </div>

    <h3>Prescription<?= $exam ? ' · ' . e(format_date($exam['exam_date'])) : '' ?></h3>
    <?php if ($exam): ?>
        <table class="rx">
            <thead>
            <tr><th></th><th colspan="3">RIGHT (OD)</th><th colspan="3">LEFT (OS)</th></tr>
            <tr><th></th><th>SPH</th><th>CYL</th><th>AXIS</th><th>SPH</th><th>CYL</th><th>AXIS</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row => $label): ?>
                <tr><th><?= $row === 'dv' ? 'Distance' : 'Near' ?></th>
                    <?php foreach (['od', 'os'] as $eye): $p = "{$eye}_{$row}_"; ?>
                        <td><?= e(Rx::show($exam[$p . 'sph'])) ?: '—' ?></td><td><?= e(Rx::show($exam[$p . 'cyl'])) ?: '—' ?></td><td><?= e(Rx::axis($exam[$p . 'axis'])) ?: '—' ?></td>
                    <?php endforeach; ?></tr>
            <?php endforeach; ?>
            <?php if (Rx::hasAdd($exam)): ?>
                <tr><th>Add</th><td colspan="3"><?= e(Rx::show($exam['od_add'])) ?: '—' ?></td><td colspan="3"><?= e(Rx::show($exam['os_add'])) ?: '—' ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        <div class="grid2">
            <div><span class="lbl">PD</span><span class="val"><?= e(Rx::pdSummary($exam) ?: '—') ?></span></div>
            <div><span class="lbl">Lens type</span><span class="val"><?= e(Rx::RECOMMENDATIONS[$exam['recommendation']] ?? '—') ?></span></div>
        </div>
    <?php else: ?>
        <p>No prescription attached.</p>
    <?php endif; ?>

    <h3>Frame &amp; lenses</h3>
    <div class="items">
        <?php foreach ($items as $it): $attrs = $it['attributes'] ? (json_decode($it['attributes'], true) ?: []) : []; ?>
            <div>
                <span class="role <?= e($it['item_role']) ?>"><?= e($it['item_role']) ?></span><b><?= e($it['item_name']) ?></b> × <?= (int) $it['quantity'] ?>
                <?php $sub = implode(' · ', array_filter([$it['sku'], $it['brand'], $it['model'], $it['color'], $it['size'], Product::lensSummary($attrs)])); ?>
                <?php if ($sub): ?><div class="sub" style="padding:0;border:0"><?= e($sub) ?></div><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <h3>Workshop notes</h3>
    <div class="notes"><?= e($job['notes'] ?? '') ?></div>

    <div class="checks">
        <span>Lenses cut</span><span>Fitted in frame</span>
        <span>Power checked (lensometer)</span><span>Customer called — ready</span>
    </div>

    <div class="sign">
        <div>Technician</div>
        <div>Checked by</div>
    </div>
</div>
</body>
</html>
