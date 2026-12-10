<?php
/**
 * Printable prescription. Standalone page with its own CSS (no Tailwind/CDN),
 * so it prints the same everywhere. A5 portrait by default, ?size=a4 for A4.
 */
use App\Models\Customer;
use App\Services\Prescription as Rx;

$shopName = setting('shop_name', 'Mogadisho Watch & Optical');
$phones = implode('  ·  ', array_filter([$branch['phone'] ?? null, $branch['phone2'] ?? null])) ?: setting('shop_phones', '');
$address = ($branch['address'] ?? '') ?: setting('shop_address', '');
$age = customer_age(['date_of_birth' => $exam['date_of_birth'], 'age' => $exam['age'], 'created_at' => $exam['customer_created_at']]);
$rows = array_filter(Rx::ROWS, fn ($k) => Rx::rowHasData($exam, $k), ARRAY_FILTER_USE_KEY);
$a4 = $size === 'a4';
$rxNo = 'RX-' . str_pad((string) $exam['id'], 6, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($rxNo . ' · ' . $exam['customer_name']) ?></title>
<style>
    @page { size: <?= $a4 ? 'A4' : 'A5' ?> portrait; margin: <?= $a4 ? '16mm' : '9mm' ?>; }
    :root { --ink:#0f172a; --muted:#64748b; --line:#e2e8f0; --accent:#1d4ed8; --soft:#eff6ff; }
    * { box-sizing: border-box; }
    html, body { margin: 0; color: var(--ink); font-family: "Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif; }
    body { background: #e2e8f0; font-size: <?= $a4 ? '11.5pt' : '9.5pt' ?>; }
    .sheet { background: #fff; width: <?= $a4 ? '210mm' : '148mm' ?>; min-height: <?= $a4 ? '297mm' : '210mm' ?>;
             margin: 16px auto; padding: <?= $a4 ? '16mm' : '9mm' ?>; box-shadow: 0 4px 24px rgba(15,23,42,.15);
             display: flex; flex-direction: column; }
    .toolbar { position: sticky; top: 0; z-index: 5; display: flex; gap: 8px; justify-content: center; padding: 10px; background: #0f172a; }
    .toolbar a, .toolbar button { font: 500 13px system-ui, sans-serif; padding: 7px 14px; border-radius: 8px; border: 0; cursor: pointer; text-decoration: none; background: #334155; color: #fff; }
    .toolbar .primary { background: var(--accent); }
    .toolbar .on { outline: 2px solid #93c5fd; }

    header { display: flex; align-items: center; gap: 14px; padding-bottom: 10px; border-bottom: 3px solid var(--accent); }
    header img { height: <?= $a4 ? '64px' : '46px' ?>; width: auto; max-width: 120px; object-fit: contain; }
    .brand { flex: 1; }
    .brand h1 { margin: 0; font-size: 1.45em; letter-spacing: -.01em; }
    .brand .branch { color: var(--accent); font-weight: 600; font-size: .9em; }
    .contact { text-align: right; color: var(--muted); font-size: .82em; line-height: 1.5; }

    .title { display: flex; justify-content: space-between; align-items: baseline; margin: 12px 0 8px; }
    .title h2 { margin: 0; font-size: .85em; letter-spacing: .18em; text-transform: uppercase; color: var(--accent); }
    .title .meta { color: var(--muted); font-size: .85em; }

    .patient { display: grid; grid-template-columns: 1.6fr 1fr 1fr; gap: 6px 14px; background: var(--soft); border-radius: 8px; padding: 9px 12px; }
    .patient .lbl { display: block; color: var(--muted); font-size: .72em; text-transform: uppercase; letter-spacing: .08em; }
    .patient .val { font-weight: 600; }

    table.rx { width: 100%; border-collapse: separate; border-spacing: 0; margin-top: 14px; font-variant-numeric: tabular-nums; }
    table.rx th, table.rx td { padding: <?= $a4 ? '9px 6px' : '6px 4px' ?>; text-align: center; }
    table.rx thead .eye th { font-size: .9em; color: #fff; background: var(--accent); }
    table.rx thead .eye th.os { background: #047857; }
    table.rx thead .eye th:first-child { background: transparent; }
    table.rx thead .eye th.od { border-top-left-radius: 6px; }
    table.rx thead .eye th.os { border-top-right-radius: 6px; }
    table.rx thead .cols th { font-size: .7em; letter-spacing: .1em; color: var(--muted); border-bottom: 1px solid var(--line); }
    table.rx tbody th { text-align: left; font-size: .78em; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; white-space: nowrap; }
    table.rx tbody td { font-family: "Consolas", "SFMono-Regular", Menlo, monospace; font-size: 1.08em; font-weight: 600; border-bottom: 1px solid var(--line); }
    table.rx tbody td.sep { border-left: 2px solid var(--line); }
    table.rx tbody td.va { font-weight: 400; color: var(--muted); font-size: .95em; }

    .facts { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
    .chip { border: 1px solid var(--line); border-radius: 999px; padding: 4px 12px; font-size: .88em; }
    .chip b { color: var(--accent); font-weight: 600; margin-right: 4px; }
    .remarks { margin-top: 12px; border-left: 3px solid var(--accent); padding: 6px 10px; background: #f8fafc; white-space: pre-line; font-size: .92em; }

    .grow { flex: 1; }
    footer { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; margin-top: 18px; }
    .sign { text-align: center; min-width: 45%; }
    .sign .line { border-top: 1px solid var(--ink); margin-bottom: 4px; height: <?= $a4 ? '44px' : '30px' ?>; border-top: 0; border-bottom: 1px solid var(--ink); }
    .sign .who { font-weight: 600; }
    .sign .role { color: var(--muted); font-size: .8em; }
    .note { color: var(--muted); font-size: .75em; max-width: 50%; }
    .legend { color: var(--muted); font-size: .7em; margin-top: 6px; }

    @media print {
        body { background: #fff; }
        .toolbar { display: none; }
        .sheet { margin: 0; width: auto; min-height: auto; height: calc(<?= $a4 ? '297mm - 32mm' : '210mm - 18mm' ?>); padding: 0; box-shadow: none; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <button class="primary" onclick="window.print()">Print</button>
    <a href="?size=a5" class="<?= $a4 ? '' : 'on' ?>">A5</a>
    <a href="?size=a4" class="<?= $a4 ? 'on' : '' ?>">A4</a>
    <a href="<?= url('/exams/' . (int) $exam['id']) ?>">Back</a>
</div>

<div class="sheet">
    <header>
        <?php if ($logo): ?><img src="<?= url('/media/logo/' . $logo) ?>" alt=""><?php endif; ?>
        <div class="brand">
            <h1><?= e($shopName) ?></h1>
            <div class="branch"><?= e($branch['name'] ?? '') ?></div>
        </div>
        <div class="contact">
            <?php if ($phones): ?><div><?= e($phones) ?></div><?php endif; ?>
            <?php if ($address): ?><div><?= e($address) ?></div><?php endif; ?>
        </div>
    </header>

    <div class="title">
        <h2>Eyeglass Prescription</h2>
        <div class="meta"><?= e($rxNo) ?> · <?= e(format_date($exam['exam_date'], 'd M Y')) ?></div>
    </div>

    <div class="patient">
        <div><span class="lbl">Patient</span><span class="val"><?= e($exam['customer_name']) ?></span></div>
        <div><span class="lbl">Customer no.</span><span class="val"><?= e($exam['customer_code']) ?></span></div>
        <div><span class="lbl">Age / Gender</span><span class="val"><?= e(implode(' / ', array_filter([$age !== null ? $age . ' yrs' : null, Customer::GENDERS[$exam['gender']] ?? null])) ?: '—') ?></span></div>
        <div><span class="lbl">Phone</span><span class="val"><?= e($exam['customer_phone']) ?></span></div>
    </div>

    <table class="rx">
        <thead>
        <tr class="eye"><th></th><th colspan="4" class="od">RIGHT EYE (OD)</th><th colspan="4" class="os">LEFT EYE (OS)</th></tr>
        <tr class="cols"><th></th><th>SPH</th><th>CYL</th><th>AXIS</th><th>VA</th><th>SPH</th><th>CYL</th><th>AXIS</th><th>VA</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row => $rowLabel): ?>
            <tr>
                <th><?= $row === 'dv' ? 'Distance' : 'Near' ?></th>
                <?php foreach (['od', 'os'] as $eye): $p = "{$eye}_{$row}_"; ?>
                    <td class="<?= $eye === 'os' ? 'sep' : '' ?>"><?= e(Rx::show($exam[$p . 'sph'])) ?: '—' ?></td>
                    <td><?= e(Rx::show($exam[$p . 'cyl'])) ?: '—' ?></td>
                    <td><?= e(Rx::axis($exam[$p . 'axis'])) ?: '—' ?></td>
                    <td class="va"><?= e($exam[$p . 'va']) ?: '—' ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (Rx::hasAdd($exam)): ?>
            <tr>
                <th>Add</th>
                <td colspan="4"><?= e(Rx::show($exam['od_add'])) ?: '—' ?></td>
                <td colspan="4" class="sep"><?= e(Rx::show($exam['os_add'])) ?: '—' ?></td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
    <div class="legend">PL = plano (0.00) · SPH sphere · CYL cylinder · VA visual acuity</div>

    <div class="facts">
        <?php if ($pd = Rx::pdSummary($exam)): ?><span class="chip"><?= e($pd) ?></span><?php endif; ?>
        <?php if (isset(Rx::RECOMMENDATIONS[$exam['recommendation']])): ?><span class="chip"><b>Lens</b><?= e(Rx::RECOMMENDATIONS[$exam['recommendation']]) ?></span><?php endif; ?>
    </div>

    <?php if ($exam['remarks']): ?>
        <div class="remarks"><?= e($exam['remarks']) ?></div>
    <?php endif; ?>

    <div class="grow"></div>

    <footer>
        <div class="note">Printed <?= e(date('d M Y, H:i')) ?></div>
        <div class="sign">
            <div class="line"></div>
            <div class="who">Dr. <?= e($exam['doctor_name'] ?? '') ?></div>
            <div class="role">Signature</div>
        </div>
    </footer>
</div>
</body>
</html>
