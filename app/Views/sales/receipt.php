<?php
/**
 * 80mm thermal receipt (≈72mm printable). Self-contained CSS, no CDN.
 */
use App\Models\Sale;
$s = $sale;
$isVoid = $s['status'] === 'void';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($s['invoice_no']) ?></title>
<style>
    @page { size: 80mm auto; margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e6e6e6; font-family: "Segoe UI", Arial, sans-serif; color: #000; }
    .paper { width: 80mm; margin: 12px auto; background: #fff; padding: 4mm 4mm 6mm; font-size: 11.5px; line-height: 1.35; box-shadow: 0 2px 12px rgba(0,0,0,.15); }
    .c { text-align: center; } .r { text-align: right; } .b { font-weight: 700; }
    .logo { max-height: 18mm; max-width: 40mm; display: block; margin: 0 auto 2mm; filter: grayscale(1); }
    .shop { font-size: 15px; font-weight: 800; letter-spacing: .01em; }
    .muted { color: #333; font-size: 10.5px; }
    hr { border: 0; border-top: 1px dashed #000; margin: 2.5mm 0; }
    table { width: 100%; border-collapse: collapse; }
    td { vertical-align: top; padding: .4mm 0; }
    .item td { padding-top: 1.2mm; }
    .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .tot td { font-size: 12px; }
    .grand td { font-size: 15px; font-weight: 800; padding-top: 1mm; }
    .bal { margin-top: 2mm; border: 2px solid #000; padding: 1.5mm 2mm; display: flex; justify-content: space-between; font-size: 15px; font-weight: 800; }
    .paidstamp { margin-top: 2mm; text-align: center; font-weight: 800; font-size: 14px; letter-spacing: .2em; border: 2px solid #000; padding: 1mm; }
    .void { text-align: center; font-size: 20px; font-weight: 900; letter-spacing: .3em; border: 3px double #000; padding: 1mm; margin-bottom: 2mm; }
    .toolbar { position: sticky; top: 0; display: flex; gap: 8px; justify-content: center; padding: 10px; background: #141414; }
    .toolbar a, .toolbar button { font: 500 13px system-ui, sans-serif; padding: 7px 14px; border-radius: 8px; border: 0; cursor: pointer; text-decoration: none; background: #3d3d3d; color: #fff; }
    .toolbar .primary { background: #141414; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none; }
        .paper { margin: 0; box-shadow: none; width: 80mm; }
    }
</style>
</head>
<body>
<?php include BASE_DIR . '/app/Views/sales/_receipt_toolbar.php'; ?>
<div class="paper">
    <?php if ($isVoid): ?><div class="void">VOID</div><?php endif; ?>
    <div class="c">
        <?php if ($logo): ?><img class="logo" src="<?= url('/media/logo/' . $logo) ?>" alt=""><?php endif; ?>
        <div class="shop"><?= e($shopName) ?></div>
        <div class="muted"><?= e($branch['name']) ?></div>
        <?php if ($address): ?><div class="muted"><?= e($address) ?></div><?php endif; ?>
        <?php if ($phones): ?><div class="muted">Tel: <?= e($phones) ?></div><?php endif; ?>
    </div>
    <hr>
    <table>
        <tr><td>Invoice</td><td class="r b"><?= e($s['invoice_no']) ?></td></tr>
        <tr><td>Date</td><td class="r"><?= e(date('d/m/Y H:i', strtotime($s['created_at']))) ?></td></tr>
        <tr><td>Cashier</td><td class="r"><?= e($s['cashier_name'] ?? '') ?></td></tr>
        <tr><td>Customer</td><td class="r"><?= $s['customer_id'] ? e($s['customer_name']) : 'Walk-in' ?></td></tr>
        <?php foreach ($jobs as $j): if ($j['status'] === 'cancelled') continue; ?><tr><td>Job order</td><td class="r b"><?= e($j['job_no']) ?><?= $j['promised_date'] ? '<br>Ready: ' . e(date('d/m/Y', strtotime($j['promised_date']))) : '' ?></td></tr><?php endforeach; ?>
        <?php if ($s['customer_id']): ?><tr><td>Phone</td><td class="r"><?= e($s['customer_phone']) ?></td></tr><?php endif; ?>
    </table>
    <hr>
    <table>
        <?php foreach ($items as $it): ?>
            <tr class="item"><td colspan="2" class="b"><?= e($it['item_name']) ?></td></tr>
            <tr>
                <td class="muted"><?= (int) $it['quantity'] ?> × <?= money($it['unit_price']) ?><?= (float) $it['discount'] > 0 ? '  (−' . money($it['discount']) . ')' : '' ?></td>
                <td class="num"><?= money($it['line_total']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <hr>
    <table class="tot">
        <tr><td>Subtotal</td><td class="num"><?= money($s['subtotal']) ?></td></tr>
        <?php if ((float) $s['discount'] > 0): ?><tr><td>Discount</td><td class="num">−<?= money($s['discount']) ?></td></tr><?php endif; ?>
        <tr class="grand"><td>TOTAL</td><td class="num"><?= money($s['total']) ?></td></tr>
        <tr><td>Paid</td><td class="num b"><?= money($s['paid']) ?></td></tr>
    </table>
    <?php if ($payments): ?>
        <table style="margin-top:1mm">
            <?php foreach ($payments as $p): ?>
                <tr><td class="muted">&nbsp; <?= e(date('d/m H:i', strtotime($p['created_at']))) ?> <?= e($p['method_name']) ?><?= $p['reference'] ? ' #' . e($p['reference']) : '' ?></td><td class="num muted"><?= money($p['amount']) ?></td></tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
    <?php if (!$isVoid && (float) $s['balance'] > 0): ?>
        <div class="bal"><span>BALANCE DUE</span><span><?= money($s['balance']) ?></span></div>
    <?php elseif (!$isVoid): ?>
        <div class="paidstamp">PAID IN FULL</div>
    <?php endif; ?>
    <?php if ($s['notes']): ?><hr><div class="muted"><?= nl2br(e($s['notes'])) ?></div><?php endif; ?>
    <hr>
    <?php if ($footer): ?><div class="c"><?= nl2br(e($footer)) ?></div><?php endif; ?>
    <div class="c muted" style="margin-top:2mm">Printed <?= e(date('d/m/Y H:i')) ?></div>
</div>
</body>
</html>
