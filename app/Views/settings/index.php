<?php
$s = fn (string $k, $d = '') => old($k, $settings[$k] ?? $d);
?>
<div class="mb-6">
    <h1 class="page-title">Settings</h1>
    <p class="text-sm text-slate-500">Shop-wide details used on receipts, prescriptions and reports. Branch-specific phones, logo and invoice prefix are set in <a class="text-brand-600 hover:underline" href="<?= url('/branches') ?>">Branches</a>.</p>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <form method="post" action="<?= url('/settings') ?>" enctype="multipart/form-data" class="card xl:col-span-2">
        <?= csrf_field() ?>
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="font-semibold text-slate-800">Shop details</h2></div>
        <div class="card-body grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="label" for="shop_name">Shop name *</label>
                <input class="<?= input_class('shop_name') ?>" id="shop_name" name="shop_name" value="<?= e($s('shop_name')) ?>" required maxlength="150">
                <?= field_error('shop_name') ?>
            </div>
            <div>
                <label class="label" for="shop_phones">Phone numbers</label>
                <input class="<?= input_class('shop_phones') ?>" id="shop_phones" name="shop_phones" value="<?= e($s('shop_phones')) ?>" maxlength="150" placeholder="+252 61 ... / +252 77 ...">
                <?= field_error('shop_phones') ?>
            </div>
            <div>
                <label class="label" for="exam_fee">Eye exam fee (USD) *</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">$</span>
                    <input class="<?= input_class('exam_fee', 'pl-7') ?>" id="exam_fee" name="exam_fee" type="number" step="0.01" min="0" value="<?= e($s('exam_fee', '0.00')) ?>" required>
                </div>
                <p class="hint">Charged per exam unless waived (e.g. customer buys glasses).</p>
                <?= field_error('exam_fee') ?>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="shop_address">Address</label>
                <input class="<?= input_class('shop_address') ?>" id="shop_address" name="shop_address" value="<?= e($s('shop_address')) ?>" maxlength="255">
                <?= field_error('shop_address') ?>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="receipt_footer">Default receipt footer</label>
                <textarea class="<?= input_class('receipt_footer') ?>" id="receipt_footer" name="receipt_footer" rows="2" maxlength="500"><?= e($s('receipt_footer')) ?></textarea>
                <?= field_error('receipt_footer') ?>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="shop_logo">Shop logo</label>
                <?php if (!empty($settings['shop_logo'])): ?>
                    <div class="mb-2 flex items-center gap-4">
                        <img src="<?= url('/media/logo/' . $settings['shop_logo']) ?>" alt="" class="h-14 rounded border border-slate-200 bg-white object-contain p-1">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="remove_logo" value="1" class="h-4 w-4 rounded border-slate-300"> Remove logo
                        </label>
                    </div>
                <?php endif; ?>
                <input type="file" id="shop_logo" name="shop_logo" accept="image/png,image/jpeg,image/webp" class="block text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:text-slate-700">
                <p class="hint">PNG, JPG or WEBP, max 2 MB.</p>
                <?= field_error('shop_logo') ?>
            </div>
        </div>
        <div class="flex justify-end border-t border-slate-200 px-5 py-4">
            <button class="btn-primary">Save settings</button>
        </div>
    </form>

    <div class="card h-fit" id="payment-methods">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-semibold text-slate-800">Payment methods</h2>
            <p class="text-xs text-slate-500">Shown in POS. Disable instead of deleting so old payments keep their method.</p>
        </div>
        <div class="divide-y divide-slate-100">
            <?php foreach ($methods as $m): ?>
                <form method="post" action="<?= url('/settings/payment-methods/' . (int) $m['id']) ?>" class="flex items-center gap-2 px-5 py-3">
                    <?= csrf_field() ?>
                    <input class="input !py-1.5" name="name" value="<?= e($m['name']) ?>" maxlength="50" required aria-label="Name">
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-600" title="Active">
                        <input type="checkbox" name="active" value="1" class="h-4 w-4 rounded border-slate-300" <?= $m['active'] ? 'checked' : '' ?>> Active
                    </label>
                    <button class="btn-light btn-sm">Save</button>
                </form>
            <?php endforeach; ?>
        </div>
        <form method="post" action="<?= url('/settings/payment-methods') ?>" class="flex gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 rounded-b-xl">
            <?= csrf_field() ?>
            <input class="input" name="name" placeholder="New method, e.g. Sahal" maxlength="50" required>
            <button class="btn-primary btn-sm">Add</button>
        </form>
    </div>
</div>
