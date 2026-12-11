<?php /** Screen-only toolbar shared by both receipt formats (hidden inside the app popup: $embed). */ ?>
<?php if (!empty($embed)): ?>
<style>body { background: #fff !important; } .toolbar { display: none !important; }</style>
<?php else: ?>
<div class="toolbar">
    <button class="primary" onclick="window.print()">Print</button>
    <?php if (input('format') === 'a4'): ?>
        <a href="<?= url('/sales/' . (int) $sale['id'] . '/receipt') ?>">80mm receipt</a>
    <?php else: ?>
        <a href="<?= url('/sales/' . (int) $sale['id'] . '/receipt', ['format' => 'a4']) ?>">A4 invoice</a>
    <?php endif; ?>
    <a href="<?= url('/sales/' . (int) $sale['id']) ?>">View sale</a>
    <?php if (can('pos.use')): ?><a href="<?= url('/pos') ?>" class="<?= $fromPos ? 'primary' : '' ?>" id="new-sale">New sale</a><?php endif; ?>
</div>
<?php endif; ?>
<?php if ($auto): ?>
<script>
    window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 250); });
    <?php if ($fromPos): ?>window.addEventListener('afterprint', function () { document.getElementById('new-sale') && document.getElementById('new-sale').focus(); });<?php endif; ?>
</script>
<?php endif; ?>
