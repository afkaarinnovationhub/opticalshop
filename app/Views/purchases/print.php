<?php /** Purchase invoice record (A4). */ use App\Models\Purchase; $void = $p['status'] === 'void'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($p['purchase_no']) ?></title>
<style>
    @page { size: A4; margin: 15mm; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e6e6e6; font-family: "Segoe UI", system-ui, Arial, sans-serif; color: #141414; font-size: 10.5pt; }
    .sheet { width: 210mm; min-height: 297mm; margin: 16px auto; padding: 15mm; background: #fff; box-shadow: 0 4px 24px rgba(15,23,42,.15); position: relative; }
    header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #141414; padding-bottom: 10px; }
    header img { max-height: 56px; max-width: 150px; object-fit: contain; }
    .shop { font-size: 16pt; font-weight: 700; } .muted { color: #737373; }
    .doc { text-align: right; } .doc h1 { margin: 0; font-size: 18pt; letter-spacing: .1em; color: #141414; }
    .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin: 16px 0; }
    .box { background: #fafafa; border-radius: 8px; padding: 10px 14px; }
    .lbl { font-size: 8pt; text-transform: uppercase; letter-spacing: .1em; color: #737373; }
    table.items { width: 100%; border-collapse: collapse; }
    table.items th { text-align: left; font-size: 8pt; text-transform: uppercase; color: #737373; border-bottom: 2px solid #e6e6e6; padding: 8px 6px; }
    table.items td { padding: 8px 6px; border-bottom: 1px solid #e6e6e6; }
    .num { text-align: right; font-variant-numeric: tabular-nums; }
    .totals { margin-left: auto; width: 45%; margin-top: 10px; border-collapse: collapse; }
    .totals td { padding: 5px 6px; } .totals .g td { font-weight: 700; font-size: 12pt; border-top: 2px solid #141414; }
    .totals .o td { font-weight: 700; color: #8c5049; background: #faf5f4; }
    .stamp { position: absolute; top: 120mm; left: 50%; transform: translateX(-50%) rotate(-18deg); font-size: 72pt; font-weight: 900; color: rgba(185,28,28,.18); }
    .toolbar { position: sticky; top: 0; display: flex; gap: 8px; justify-content: center; padding: 10px; background: #141414; }
    .toolbar a, .toolbar button { font: 500 13px system-ui, sans-serif; padding: 7px 14px; border-radius: 8px; border: 0; cursor: pointer; text-decoration: none; background: #3d3d3d; color: #fff; }
    .toolbar .primary { background: #141414; }
    @media print { body { background: #fff; } .toolbar { display: none; } .sheet { margin: 0; width: auto; min-height: auto; padding: 0; box-shadow: none; } * { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
</style>
</head>
<body>
<?php if (input('embed')): /* shown inside the app popup */ ?>
<style>body { background: #fff !important; } .sheet { box-shadow: none; margin: 0 auto; }</style>
<?php else: ?>
<div class="toolbar"><button class="primary" onclick="window.print()">Print</button><a href="<?= url('/purchases/' . (int) $p['id']) ?>">Back</a></div>
<?php endif; ?>
<div class="sheet">
    <?php if ($void): ?><div class="stamp">VOID</div><?php endif; ?>
    <header>
        <div style="display:flex;gap:12px;align-items:center"><?php if ($logo): ?><img src="<?= url('/media/logo/' . $logo) ?>" alt=""><?php endif; ?>
            <div><div class="shop"><?= e($shopName) ?></div><div class="muted"><?= e($branch['name']) ?></div></div></div>
        <div class="doc"><h1>PURCHASE</h1><div style="font-family:Consolas,monospace;font-weight:600"><?= e($p['purchase_no']) ?></div>
            <div class="muted"><?= e(format_date($p['invoice_date'])) ?><?= $p['due_date'] ? ' · due ' . e(format_date($p['due_date'])) : '' ?></div></div>
    </header>
    <div class="meta">
        <div class="box"><div class="lbl">Supplier</div><div style="font-weight:600"><?= e($supplier['name']) ?></div>
            <div class="muted"><?= e(implode(' · ', array_filter([$supplier['contact_person'], $supplier['phone'], $supplier['address']]))) ?></div></div>
        <div class="box"><div class="lbl"><?= $p['type'] === 'opening' ? 'Type' : 'Supplier invoice no.' ?></div>
            <div style="font-weight:600"><?= $p['type'] === 'opening' ? 'Old debt (before the system)' : e($p['supplier_invoice_no'] ?: '—') ?></div>
            <div class="muted">Status: <?= e(Purchase::STATUSES[$p['status']]) ?></div></div>
    </div>
    <?php if ($items): ?>
    <table class="items">
        <thead><tr><th>#</th><th>Item</th><th class="num">Qty</th><th class="num">Unit cost</th><th class="num">Amount</th></tr></thead>
        <tbody><?php foreach ($items as $i => $it): ?>
            <tr><td class="muted"><?= $i + 1 ?></td><td><?= e($it['item_name']) ?> <span class="muted" style="font-size:8.5pt"><?= e($it['sku']) ?></span></td>
                <td class="num"><?= (int) $it['quantity'] ?></td><td class="num"><?= money($it['unit_cost']) ?></td><td class="num"><?= money($it['line_total']) ?></td></tr>
        <?php endforeach; ?></tbody>
    </table>
    <?php endif; ?>
    <table class="totals">
        <tr><td class="muted">Subtotal</td><td class="num"><?= money($p['subtotal']) ?></td></tr>
        <?php if ($p['discount'] > 0): ?><tr><td class="muted">Discount</td><td class="num">−<?= money($p['discount']) ?></td></tr><?php endif; ?>
        <tr class="g"><td>Total</td><td class="num"><?= money($p['total']) ?></td></tr>
        <tr><td class="muted">Paid</td><td class="num"><?= money($p['paid']) ?></td></tr>
        <?php if (!$void): ?><tr class="<?= $p['balance'] > 0 ? 'o' : '' ?>"><td>Still owed</td><td class="num"><?= money($p['balance']) ?></td></tr><?php endif; ?>
    </table>
    <?php if ($payments): ?>
        <div style="margin-top:18px;font-size:9.5pt"><div class="lbl">Payments</div>
            <?php foreach ($payments as $pp): ?><div><?= e($pp['voucher_no']) ?> — <?= e(date('d M Y', strtotime($pp['created_at']))) ?> — <?= e($pp['method_name']) ?>: <b><?= money($pp['allocated']) ?></b><?= $pp['status'] === 'void' ? ' (void)' : '' ?></div><?php endforeach; ?></div>
    <?php endif; ?>
    <?php if ($p['notes']): ?><p class="muted" style="margin-top:14px">Notes: <?= e($p['notes']) ?></p><?php endif; ?>
</div>
</body>
</html>
