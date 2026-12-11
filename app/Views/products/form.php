<?php
use App\Models\Product;

$isEdit = $product !== null;
$v = fn (string $k, $d = '') => old($k, $product[$k] ?? $d);
$attrs = $product['attrs'] ?? [];
$oldCoatings = old('coatings', $attrs['coatings'] ?? []);
$action = $isEdit ? url('/products/' . (int) $product['id']) : url('/products');
$catMeta = [];
foreach ($categories as $c) {
    $catMeta[(int) $c['id']] = ['lens' => (bool) $c['is_lens'], 'track' => (bool) $c['track_stock']];
}
$selectedCat = (int) old('category_id', $categoryId ?: ($categories[0]['id'] ?? 0));
$pick = (bool) input('pick'); // opened from "+ New product" on Receive goods: no opening stock there
$track = $isEdit ? (bool) $v('track_stock', 1) : (bool) old('track_stock', $catMeta[$selectedCat]['track'] ?? true);
?>
<div class="mb-6" data-modal-head>
    <a href="<?= $isEdit ? url('/products/' . (int) $product['id']) : url('/products') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; <?= $isEdit ? e($product['name']) : 'Products' ?></a>
    <h1 class="page-title mt-1"><?= $isEdit ? 'Edit product <span class="font-mono text-base text-slate-400">' . e($product['sku']) . '</span>' : 'New product' ?></h1>
    <p class="mt-1 text-sm text-slate-500" data-modal-sub><?= $isEdit ? 'Update the product details and prices.' : ($pick ? 'Create the product, then enter the quantity received.' : 'Add a product to the catalogue. Fields marked * are required.') ?></p>
</div>

<form method="post" action="<?= $action ?><?= $pick ? '?pick=1' : '' ?>" class="card max-w-4xl" data-enter-next data-modal-plain data-modal-size="xl"
      x-data='{ cat: <?= $selectedCat ?>, meta: <?= e(json_encode($catMeta)) ?>, track: <?= $track ? 'true' : 'false' ?>, isEdit: <?= $isEdit ? 'true' : 'false' ?> }'
      x-init="$watch('cat', c => { if (!isEdit && meta[c]) track = meta[c].track })">
    <?= csrf_field() ?>
    <div class="card-body grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="sm:col-span-2">
            <label class="label" for="name">Product name *</label>
            <input class="<?= input_class('name') ?>" id="name" name="name" value="<?= e($v('name', $isEdit ? '' : (string) input('name', ''))) ?>" required maxlength="150" autofocus placeholder="e.g. Ray-Ban RB5154 Clubmaster">
            <?= field_error('name') ?>
        </div>
        <div class="sm:col-span-2">
            <label class="label" for="category_id">Category *</label>
            <select class="<?= input_class('category_id') ?>" id="category_id" name="category_id" x-model.number="cat" required>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $selectedCat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?><?= $c['active'] ? '' : ' (inactive)' ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error('category_id') ?>
        </div>

        <?php foreach (['brand' => 'Brand', 'model' => 'Model', 'color' => 'Color', 'size' => 'Size'] as $k => $label): ?>
            <div>
                <label class="label" for="<?= $k ?>"><?= $label ?></label>
                <input class="<?= input_class($k) ?>" id="<?= $k ?>" name="<?= $k ?>" value="<?= e($v($k)) ?>" maxlength="<?= in_array($k, ['brand', 'model'], true) ? 100 : 50 ?>" <?= $k === 'size' ? 'placeholder="e.g. 52-18-140"' : '' ?>>
                <?= field_error($k) ?>
            </div>
        <?php endforeach; ?>

        <div>
            <label class="label" for="cost_price">Cost price *</label>
            <div class="relative"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">$</span>
                <input class="<?= input_class('cost_price', 'pl-7') ?>" id="cost_price" name="cost_price" type="number" step="0.01" min="0" value="<?= e($v('cost_price', '0.00')) ?>" required></div>
            <?= field_error('cost_price') ?>
        </div>
        <div>
            <label class="label" for="sale_price">Sale price *</label>
            <div class="relative"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">$</span>
                <input class="<?= input_class('sale_price', 'pl-7') ?>" id="sale_price" name="sale_price" type="number" step="0.01" min="0" value="<?= e($v('sale_price', '0.00')) ?>" required></div>
            <?= field_error('sale_price') ?>
        </div>
        <div>
            <label class="label" for="reorder_level">Reorder level</label>
            <input class="<?= input_class('reorder_level') ?>" id="reorder_level" name="reorder_level" type="number" min="0" value="<?= e($v('reorder_level', '0')) ?>" :disabled="!track">
            <p class="hint">Low-stock alert at or below this. 0 = no alert.</p>
            <?= field_error('reorder_level') ?>
        </div>
        <div>
            <label class="label" for="barcode">Barcode</label>
            <input class="<?= input_class('barcode') ?>" id="barcode" name="barcode" value="<?= e($v('barcode')) ?>" maxlength="50" placeholder="optional">
            <?= field_error('barcode') ?>
        </div>

        <?php if (!$isEdit && !$pick): ?>
            <div x-show="track">
                <label class="label" for="opening_stock">Opening stock</label>
                <input class="<?= input_class('opening_stock') ?>" id="opening_stock" name="opening_stock" type="number" min="0" value="<?= e(old('opening_stock', '0')) ?>">
                <p class="hint">Quantity in the current branch now.</p>
                <?= field_error('opening_stock') ?>
            </div>
        <?php endif; ?>

        <div class="flex flex-col justify-end gap-2 pb-2 text-sm text-slate-700 <?= ($isEdit || $pick) ? 'lg:col-span-2' : '' ?>">
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="track_stock" value="1" class="h-4 w-4 rounded border-slate-300" x-model="track"> Track stock</label>
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="active" value="1" class="h-4 w-4 rounded border-slate-300" <?= $v('active', 1) ? 'checked' : '' ?>> Active (can be sold)</label>
        </div>

        <!-- Lens attributes (only for lens categories) -->
        <fieldset class="rounded-xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2 lg:col-span-4" x-show="meta[cat] && meta[cat].lens" x-cloak>
            <legend class="px-1 text-sm font-semibold text-slate-700">Lens details</legend>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="label" for="lens_type">Lens type</label>
                    <select class="input" id="lens_type" name="lens_type">
                        <option value="">—</option>
                        <?php foreach (Product::LENS_TYPES as $k => $label): ?>
                            <option value="<?= e($k) ?>" <?= old('lens_type', $attrs['lens_type'] ?? '') === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="label" for="material">Material / index</label>
                    <input class="input" id="material" name="material" value="<?= e(old('material', $attrs['material'] ?? '')) ?>" maxlength="50" placeholder="e.g. CR-39 1.56, Poly 1.59">
                </div>
                <div>
                    <label class="label" for="power_range">Power range</label>
                    <input class="input" id="power_range" name="power_range" value="<?= e(old('power_range', $attrs['power_range'] ?? '')) ?>" maxlength="50" placeholder="e.g. -6.00 to +4.00">
                </div>
                <div>
                    <span class="label">Coatings</span>
                    <div class="flex flex-col gap-1 text-sm">
                        <?php foreach (Product::COATINGS as $k => $label): ?>
                            <label class="inline-flex items-center gap-2"><input type="checkbox" name="coatings[]" value="<?= e($k) ?>" class="h-4 w-4 rounded border-slate-300" <?= in_array($k, (array) $oldCoatings, true) ? 'checked' : '' ?>> <?= e($label) ?></label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </fieldset>

        <div class="sm:col-span-2 lg:col-span-4">
            <label class="label" for="description">Description</label>
            <textarea class="<?= input_class('description') ?>" id="description" name="description" rows="2" maxlength="2000"><?= e($v('description')) ?></textarea>
        </div>
    </div>
    <div class="form-footer flex flex-wrap justify-end gap-2 border-t border-slate-200 px-5 py-4">
        <button class="btn-primary order-last"><?= $isEdit ? 'Save changes' : ($pick ? 'Create & add to list' : 'Create product') ?></button>
        <a href="<?= $isEdit ? url('/products/' . (int) $product['id']) : url('/products') ?>" class="btn-light" data-modal-close>Cancel</a>
        <?php if (!$isEdit && !$pick): ?><button class="btn-light" name="save_new" value="1">Create &amp; add another</button><?php endif; ?>
    </div>
</form>
