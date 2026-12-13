<?php /** Supplier payment voucher (A5). Self-contained CSS. */ $void = $pay['status'] === 'void'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pay['voucher_no']) ?> · Payment voucher</title>
<style>
    @page { size: A5 portrait; margin: 10mm; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e6e6e6; font-family: "Segoe UI", system-ui, Arial, sans-serif; color: #141414; font-size: 10pt; }
    .sheet { width: 148mm; min-height: 210mm; margin: 16px auto; padding: 10mm; background: #fff; box-shadow: 0 4px 24px rgba(15,23,42,.15); position: relative; }
    header { display: flex; justify-content: space-between; align-items: center; gap: 12px; border-bottom: 3px solid #141414; padding-bottom: 8px; }
    header img { max-height: 44px; max-width: 110px; object-fit: contain; }
    .shop { font-size: 14pt; font-weight: 700; } .muted { color: #737373; font-size: 8.5pt; }
    h1 { margin: 14px 0 2px; font-size: 11pt; letter-spacing: .2em; text-transform: uppercase; color: #141414; }
    .no { font-family: Consolas, monospace; font-weight: 700; font-size: 12pt; }
    .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 16px; margin: 12px 0; }
    .lbl { display: block; font-size: 7pt; text-transform: uppercase; letter-spacing: .1em; color: #737373; }
    .val { font-weight: 600; }
    .amount { margin: 14px 0; padding: 12px; border: 2px solid #141414; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; }
    .amount b { font-size: 20pt; }
    table { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 9pt; }
    th { text-align: left; font-size: 7pt; text-transform: uppercase; letter-spacing: .08em; color: #737373; border-bottom: 1px solid #d2d2d2; padding: 5px 4px; }
    td { padding: 6px 4px; border-bottom: 1px solid #e6e6e6; } .r { text-align: right; font-variant-numeric: tabular-nums; }
    .owed { margin-top: 10px; text-align: right; font-size: 9.5pt; }
    .sign { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 36px; font-size: 8pt; color: #737373; }
    .sign div { border-top: 1px solid #141414; padding-top: 3px; }
    .stamp { position: absolute; top: 70mm; left: 50%; transform: translateX(-50%) rotate(-18deg); font-size: 48pt; font-weight: 900; color: rgba(185,28,28,.2); letter-spacing: .2em; }
    .toolbar { position: sticky; top: 0; display: flex; gap: 8px; justify-content: center; padding: 10px; background: #141414; }
    .toolbar a, .toolbar button { font: 500 13px system-ui, sans-serif; padding: 7px 14px; border-radius: 8px; border: 0; cursor: pointer; text-decoration: none; background: #3d3d3d; color: #fff; }
    .toolbar .primary { background: #141414; }
    @media print { body { background: #fff; } .toolbar { display: none; } .sheet { margin: 0; width: auto; min-height: auto; padding: 0; box-shadow: none; } * { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
</style>
</head>
<body>
<?php if (input('embed')): /* shown inside the app popup */ ?>
<style>body { background: #fff !important; } .sheet { box-shadow: none; }</style>
<?php else: ?>
<div class="toolbar"><button class="primary" onclick="window.print()">Print</button><a href="<?= url('/suppliers/' . (int) $pay['supplier_id']) ?>">Back to supplier</a></div>
<?php endif; ?>
<div class="sheet">
    <?php if ($void): ?><div class="stamp">VOID</div><?php endif; ?>
    <header>
        <div><div class="shop"><?= e($shopName) ?></div><div class="muted"><?= e($branch['name']) ?><?= $branch['phone'] ? ' · ' . e($branch['phone']) : '' ?></div></div>
        <?php if ($logo): ?><img src="<?= url('/media/logo/' . $logo) ?>" alt=""><?php endif; ?>
    </header>
    <h1>Payment voucher</h1>
    <div class="no"><?= e($pay['voucher_no']) ?></div>

    <div class="grid">
        <div><span class="lbl">Paid to</span><span class="val"><?= e($pay['supplier_name']) ?></span><?php if ($pay['contact_person']): ?><div class="muted"><?= e($pay['contact_person']) ?></div><?php endif; ?></div>
        <div><span class="lbl">Date</span><span class="val"><?= e(date('d M Y, H:i', strtotime($pay['created_at']))) ?></span></div>
        <div><span class="lbl">Method</span><span class="val"><?= e($pay['method_name']) ?></span></div>
        <div><span class="lbl">Reference</span><span class="val"><?= e($pay['reference'] ?: '—') ?></span></div>
    </div>

    <div class="amount"><span>Amount paid</span><b><?= money($pay['amount']) ?></b></div>

    <div class="lbl">Applied to invoices</div>
    <table>
        <thead><tr><th>Invoice</th><th>Their no.</th><th>Date</th><th class="r">Invoice total</th><th class="r">Paid now</th></tr></thead>
        <tbody>
        <?php foreach ($alloc as $a): ?>
            <tr><td><?= e($a['purchase_no']) ?></td><td><?= e($a['supplier_invoice_no'] ?: '—') ?></td><td><?= e(date('d/m/Y', strtotime($a['invoice_date']))) ?></td>
                <td class="r"><?= money($a['total']) ?></td><td class="r"><b><?= money($a['amount']) ?></b></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="owed">Still owed to this supplier: <b><?= money($stillOwed) ?></b></div>
    <?php if ($pay['notes']): ?><p class="muted">Note: <?= e($pay['notes']) ?></p><?php endif; ?>
    <?php if ($void): ?><p class="muted">Voided: <?= e($pay['void_reason']) ?></p><?php endif; ?>

    <div class="sign"><div>Paid by: <?= e($pay['paid_by_name'] ?? '') ?></div><div>Received by (supplier) — name &amp; signature</div></div>
</div>
</body>
</html>
