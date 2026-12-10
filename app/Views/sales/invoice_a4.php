<?php
/** A4 invoice. Self-contained CSS, no CDN. */
use App\Models\Sale;
$s = $sale;
$isVoid = $s['status'] === 'void';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Invoice <?= e($s['invoice_no']) ?></title>
<style>
    @page { size: A4; margin: 15mm; }
    :root { --accent: #1d4ed8; --muted: #64748b; --line: #e2e8f0; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e2e8f0; font-family: "Segoe UI", system-ui, Arial, sans-serif; color: #0f172a; font-size: 10.5pt; }
    .sheet { width: 210mm; min-height: 297mm; margin: 16px auto; padding: 15mm; background: #fff; box-shadow: 0 4px 24px rgba(15,23,42,.15); position: relative; }
    header { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; padding-bottom: 12px; border-bottom: 3px solid var(--accent); }
    header img { max-height: 60px; max-width: 160px; object-fit: contain; }
    .shop { font-size: 18pt; font-weight: 700; }
    .muted { color: var(--muted); }
    .doc { text-align: right; }
    .doc h1 { margin: 0; font-size: 22pt; letter-spacing: .12em; color: var(--accent); }
    .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 18px 0; }
    .box { background: #f8fafc; border-radius: 8px; padding: 10px 14px; }
    .lbl { font-size: 8pt; text-transform: uppercase; letter-spacing: .1em; color: var(--muted); }
    table.items { width: 100%; border-collapse: collapse; }
    table.items th { text-align: left; font-size: 8pt; text-transform: uppercase; letter-spacing: .08em; color: var(--muted); border-bottom: 2px solid var(--line); padding: 8px 6px; }
    table.items td { padding: 9px 6px; border-bottom: 1px solid var(--line); }
    .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .totals { margin-left: auto; width: 45%; margin-top: 12px; border-collapse: collapse; }
    .totals td { padding: 5px 6px; }
    .totals .grand td { font-size: 13pt; font-weight: 700; border-top: 2px solid #0f172a; }
    .totals .bal td { font-size: 13pt; font-weight: 700; color: #b91c1c; background: #fef2f2; }
    .stamp { position: absolute; top: 120mm; left: 50%; transform: translateX(-50%) rotate(-18deg); font-size: 72pt; font-weight: 900; color: rgba(185,28,28,.18); letter-spacing: .2em; }
    .pays { margin-top: 18px; font-size: 9.5pt; }
    footer { margin-top: 30px; padding-top: 10px; border-top: 1px solid var(--line); text-align: center; color: var(--muted); font-size: 9pt; }
    .toolbar { position: sticky; top: 0; z-index: 5; display: flex; gap: 8px; justify-content: center; padding: 10px; background: #0f172a; }
    .toolbar a, .toolbar button { font: 500 13px system-ui, sans-serif; padding: 7px 14px; border-radius: 8px; border: 0; cursor: pointer; text-decoration: none; background: #334155; color: #fff; }
    .toolbar .primary { background: var(--accent); }
    @media print { body { background: #fff; } .toolbar { display: none; } .sheet { margin: 0; width: auto; min-height: auto; padding: 0; box-shadow: none; } * { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
</style>
</head>
<body>
<?php include BASE_DIR . '/app/Views/sales/_receipt_toolbar.php'; ?>
<div class="sheet">
    <?php if ($isVoid): ?><div class="stamp">VOID</div><?php endif; ?>
    <header>
        <div style="display:flex;gap:14px;align-items:center">
            <?php if ($logo): ?><img src="<?= url('/media/logo/' . $logo) ?>" alt=""><?php endif; ?>
            <div>
                <div class="shop"><?= e($shopName) ?></div>
                <div class="muted"><?= e($branch['name']) ?></div>
                <?php if ($address): ?><div class="muted"><?= e($address) ?></div><?php endif; ?>
                <?php if ($phones): ?><div class="muted">Tel: <?= e($phones) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="doc">
            <h1>INVOICE</h1>
            <div style="font-weight:600;font-family:Consolas,monospace"><?= e($s['invoice_no']) ?></div>
            <div class="muted"><?= e(date('d M Y, H:i', strtotime($s['created_at']))) ?></div>
        </div>
    </header>

    <div class="meta">
        <div class="box">
            <div class="lbl">Bill to</div>
            <?php if ($s['customer_id']): ?>
                <div style="font-weight:600"><?= e($s['customer_name']) ?></div>
                <div class="muted"><?= e($s['customer_code']) ?> · <?= e($s['customer_phone']) ?></div>
            <?php else: ?>
                <div style="font-weight:600">Walk-in customer</div>
            <?php endif; ?>
        </div>
        <div class="box">
            <div class="lbl">Status</div>
            <div style="font-weight:600"><?= e(Sale::STATUSES[$s['status']]) ?></div>
            <div class="muted">Served by <?= e($s['cashier_name'] ?? '') ?></div>
        </div>
    </div>

    <table class="items">
        <thead><tr><th style="width:5%">#</th><th>Item</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Discount</th><th class="num">Amount</th></tr></thead>
        <tbody>
        <?php foreach ($items as $i => $it): ?>
            <tr>
                <td class="muted"><?= $i + 1 ?></td>
                <td><?= e($it['item_name']) ?><?php if ($it['sku']): ?><div class="muted" style="font-size:8.5pt"><?= e($it['sku']) ?></div><?php endif; ?></td>
                <td class="num"><?= (int) $it['quantity'] ?></td>
                <td class="num"><?= money($it['unit_price']) ?></td>
                <td class="num"><?= (float) $it['discount'] > 0 ? '−' . money($it['discount']) : '' ?></td>
                <td class="num"><?= money($it['line_total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <table class="totals">
        <tr><td class="muted">Subtotal</td><td class="num"><?= money($s['subtotal']) ?></td></tr>
        <?php if ((float) $s['discount'] > 0): ?><tr><td class="muted">Discount</td><td class="num">−<?= money($s['discount']) ?></td></tr><?php endif; ?>
        <tr class="grand"><td>Total</td><td class="num"><?= money($s['total']) ?></td></tr>
        <tr><td class="muted">Paid</td><td class="num"><?= money($s['paid']) ?></td></tr>
        <?php if (!$isVoid): ?><tr class="<?= (float) $s['balance'] > 0 ? 'bal' : '' ?>"><td>Balance due</td><td class="num"><?= money($s['balance']) ?></td></tr><?php endif; ?>
    </table>

    <?php if ($payments): ?>
        <div class="pays">
            <div class="lbl" style="margin-bottom:4px">Payments received</div>
            <?php foreach ($payments as $p): ?>
                <div><?= e(date('d M Y H:i', strtotime($p['created_at']))) ?> — <?= e($p['method_name']) ?><?= $p['reference'] ? ' (ref ' . e($p['reference']) . ')' : '' ?>: <b><?= money($p['amount']) ?></b></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if ($s['notes']): ?><div class="pays"><div class="lbl">Notes</div><?= nl2br(e($s['notes'])) ?></div><?php endif; ?>

    <footer><?= $footer ? nl2br(e($footer)) : '' ?></footer>
</div>
</body>
</html>
