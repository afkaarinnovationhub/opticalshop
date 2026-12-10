<?php
use App\Core\Auth;
use App\Models\Branch;
$branch = Branch::find((int) Auth::branchId());
?>
<script src="<?= asset('assets/js/product-picker.js') ?>"></script>
<div class="mb-6">
    <a href="<?= $product ? url('/products/' . (int) $product['id']) : url('/products') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; <?= $product ? e($product['name']) : 'Products' ?></a>
    <h1 class="page-title mt-1">Adjust stock</h1>
    <p class="text-sm text-slate-500">Correct stock at <b><?= e($branch['name']) ?></b> after a count, breakage or loss. A reason is always required and the change is audited.</p>
</div>

<?php if (!$product): ?>
    <div class="card card-body max-w-2xl" x-data @product-picked="window.location = '<?= url('/stock/adjust') ?>?product=' + $event.detail.id">
        <label class="label">Product</label>
        <?php include BASE_DIR . '/app/Views/partials/product_picker.php'; ?>
    </div>
<?php elseif (!$product['track_stock']): ?>
    <div class="card card-body max-w-2xl text-sm text-slate-600">Stock is not tracked for <b><?= e($product['name']) ?></b> (service).</div>
<?php else: ?>
    <form method="post" action="<?= url('/stock/adjust') ?>" class="card max-w-2xl"
          x-data="{ mode: 'set', qty: <?= (int) $current ?>, current: <?= (int) $current ?>,
                    get result() { const n = parseInt(this.qty) || 0; return this.mode === 'add' ? this.current + n : this.mode === 'remove' ? this.current - n : n; } }"
          data-confirm="Apply this stock adjustment? It will be recorded in the audit log.">
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
        <div class="card-body space-y-5">
            <div class="flex items-center justify-between rounded-lg bg-slate-50 px-4 py-3">
                <div><div class="font-medium text-slate-800"><?= e($product['name']) ?></div><div class="font-mono text-xs text-slate-400"><?= e($product['sku']) ?></div></div>
                <div class="text-right"><div class="text-xs text-slate-500">Current stock</div><div class="text-2xl font-semibold"><?= (int) $current ?></div></div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <span class="label">Adjustment</span>
                    <div class="flex flex-col gap-1.5 text-sm">
                        <label class="inline-flex items-center gap-2"><input type="radio" name="mode" value="set" x-model="mode"> Set to counted quantity</label>
                        <label class="inline-flex items-center gap-2"><input type="radio" name="mode" value="add" x-model="mode" @change="qty = 1"> Add (found / returned to stock)</label>
                        <label class="inline-flex items-center gap-2"><input type="radio" name="mode" value="remove" x-model="mode" @change="qty = 1"> Remove (broken / lost / damaged)</label>
                    </div>
                </div>
                <div>
                    <label class="label" for="quantity" x-text="mode === 'set' ? 'Counted quantity' : 'Quantity'"></label>
                    <input class="input text-right text-lg" id="quantity" name="quantity" type="number" min="0" step="1" x-model="qty" required autofocus>
                    <p class="mt-2 text-sm">New stock will be: <b x-text="result" :class="result < 0 ? 'text-red-600' : ''"></b></p>
                </div>
            </div>
            <div>
                <label class="label" for="reason">Reason *</label>
                <input class="input" id="reason" name="reason" required minlength="3" maxlength="255" placeholder="e.g. Monthly stock count, Lens broken during cutting">
            </div>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
            <a href="<?= url('/products/' . (int) $product['id']) ?>" class="btn-light">Cancel</a>
            <button class="btn-primary" :disabled="result < 0">Apply adjustment</button>
        </div>
    </form>
<?php endif; ?>
