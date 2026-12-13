<?php /** Printable supplier statement (A4). Expects $s, $lines (newest first), $branch, $logo, $shopName. */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($s['name']) ?> · Statement</title>
<style>
    @page { size: A4; margin: 15mm; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e6e6e6; font-family: "Segoe UI", system-ui, Arial, sans-serif; color: #141414; font-size: 10.5pt; }
    .sheet { width: 210mm; min-height: 297mm; margin: 16px auto; padding: 15mm; background: #fff; box-shadow: 0 4px 24px rgba(0,0,0,.12); }
    header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #141414; padding-bottom: 10px; }
    header img { max-height: 56px; max-width: 150px; object-fit: contain; }
    .shop { font-size: 16pt; font-weight: 700; } .muted { color: #737373; }
    .doc { text-align: right; } .doc h1 { margin: 0; font-size: 16pt; letter-spacing: .1em; }
    .account { display: flex; justify-content: space-between; gap: 16px; margin: 16px 0; padding: 12px 14px; background: #fafafa; border-radius: 8px; }
    .lbl { font-size: 8pt; text-transform: uppercase; letter-spacing: .1em; color: #737373; }
    .tot { display: flex; gap: 10px; } .tot div { border: 1px solid #e6e6e6; border-radius: 6px; padding: 6px 10px; text-align: right; background: #fff; }
    .tot b { display: block; font-size: 11pt; } .due b { color: #8c5049; }
    table { width: 100%; border-collapse: collapse; }
    th { text-align: left; font-size: 8pt; text-transform: uppercase; color: #737373; border-bottom: 2px solid #e6e6e6; padding: 8px 6px; }
    td { padding: 7px 6px; border-bottom: 1px solid #e6e6e6; vertical-align: top; }
    .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .mono { font-family: Consolas, monospace; font-size: 9.5pt; }
    .pay { color: #4b6a55; }
    @media print { body { background: #fff; } .sheet { margin: 0; width: auto; min-height: auto; padding: 0; box-shadow: none; } * { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
</style>
<?php if (input('embed')): ?><style>body { background: #fff; } .sheet { box-shadow: none; margin: 0 auto; }</style><?php endif; ?>
</head>
<body>
<div class="sheet">
    <header>
        <div style="display:flex;gap:12px;align-items:center"><?php if ($logo): ?><img src="<?= url('/media/logo/' . $logo) ?>" alt=""><?php endif; ?>
            <div><div class="shop"><?= e($shopName) ?></div><div class="muted"><?= e($branch['name'] ?? '') ?><?= !empty($branch['phone']) ? ' · Tel: ' . e($branch['phone']) : '' ?></div></div></div>
        <div class="doc"><h1>STATEMENT</h1><div class="muted">Supplier account</div><div class="muted">Date: <?= e(date('d M Y')) ?></div></div>
    </header>

    <div class="account">
        <div>
            <div class="lbl">Supplier</div>
            <div style="font-weight:600;font-size:12pt"><?= e($s['name']) ?></div>
            <div class="muted"><?= e(implode(' · ', array_filter([$s['contact_person'], $s['phone'], $s['address']]))) ?></div>
        </div>
        <div class="tot">
            <div><span class="lbl">Total billed</span><b><?= money($s['purchased']) ?></b></div>
            <div><span class="lbl">Total paid</span><b><?= money($s['paid']) ?></b></div>
            <div class="due"><span class="lbl">Balance due</span><b><?= money($s['owed']) ?></b></div>
        </div>
    </div>

    <table>
        <thead><tr><th>Date</th><th>Transaction</th><th>Number / ref</th><th class="num">Amount</th><th class="num">Balance</th></tr></thead>
        <tbody>
        <?php if (!$lines): ?><tr><td colspan="5" class="muted" style="text-align:center;padding:24px">No invoices or payments.</td></tr><?php endif; ?>
        <?php foreach ($lines as $l): $inv = $l['kind'] === 'invoice'; ?>
            <tr>
                <td class="num" style="text-align:left"><?= e(format_date($l['day'])) ?></td>
                <td><?= $inv ? ($l['sub'] === 'opening' ? 'Old debt' : 'Purchase invoice') : 'Payment · ' . e($l['sub']) ?></td>
                <td><span class="mono"><?= e($l['number']) ?></span><?= $l['ref'] ? '<div class="muted" style="font-size:8.5pt">' . ($inv ? 'Their no: ' : 'Ref: ') . e($l['ref']) . '</div>' : '' ?></td>
                <td class="num <?= $inv ? '' : 'pay' ?>"><?= $inv ? money($l['amount']) : '−' . money($l['amount']) ?></td>
                <td class="num" style="font-weight:600"><?= money($l['running']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="muted" style="margin-top:14px;font-size:9pt">Balance due as of <?= e(date('d M Y')) ?>: <b style="color:#141414"><?= money($s['owed']) ?></b></p>
</div>
</body>
</html>
