<?php
$isEdit = $branch !== null;
$v = fn (string $k, $d = '') => old($k, $branch[$k] ?? $d);
$action = $isEdit ? url('/branches/' . (int) $branch['id']) : url('/branches');
?>
<div class="mb-6">
    <a href="<?= url('/branches') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Branches</a>
    <h1 class="page-title mt-1"><?= $isEdit ? 'Edit branch' : 'New branch' ?></h1>
</div>

<form method="post" action="<?= $action ?>" enctype="multipart/form-data" class="card max-w-3xl">
    <?= csrf_field() ?>
    <div class="card-body grid gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label class="label" for="name">Branch name *</label>
            <input class="<?= input_class('name') ?>" id="name" name="name" value="<?= e($v('name')) ?>" required maxlength="150" autofocus>
            <?= field_error('name') ?>
        </div>
        <div>
            <label class="label" for="code">Invoice prefix *</label>
            <input class="<?= input_class('code', 'uppercase font-mono') ?>" id="code" name="code" value="<?= e($v('code')) ?>" required maxlength="10" placeholder="MWO1">
            <p class="hint">Invoices look like <span class="font-mono"><?= e($v('code', 'MWO1') ?: 'MWO1') ?>-<?= date('Y') ?>-000123</span>.</p>
            <?= field_error('code') ?>
        </div>
        <div class="flex items-end pb-2">
            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="active" value="1" class="h-4 w-4 rounded border-slate-300" <?= $v('active', 1) ? 'checked' : '' ?>>
                Branch is active
            </label>
            <?= field_error('active') ?>
        </div>
        <div>
            <label class="label" for="phone">Phone</label>
            <input class="<?= input_class('phone') ?>" id="phone" name="phone" value="<?= e($v('phone')) ?>" maxlength="30" placeholder="+252 61 ...">
            <?= field_error('phone') ?>
        </div>
        <div>
            <label class="label" for="phone2">Second phone</label>
            <input class="<?= input_class('phone2') ?>" id="phone2" name="phone2" value="<?= e($v('phone2')) ?>" maxlength="30">
            <?= field_error('phone2') ?>
        </div>
        <div class="sm:col-span-2">
            <label class="label" for="address">Address</label>
            <input class="<?= input_class('address') ?>" id="address" name="address" value="<?= e($v('address')) ?>" maxlength="255">
            <?= field_error('address') ?>
        </div>
        <div class="sm:col-span-2">
            <label class="label" for="receipt_footer">Receipt footer</label>
            <textarea class="<?= input_class('receipt_footer') ?>" id="receipt_footer" name="receipt_footer" rows="2" maxlength="500"
                      placeholder="Leave empty to use the shop-wide footer from Settings"><?= e($v('receipt_footer')) ?></textarea>
            <?= field_error('receipt_footer') ?>
        </div>
        <div class="sm:col-span-2">
            <label class="label" for="logo">Branch logo</label>
            <?php if ($isEdit && $branch['logo_path']): ?>
                <div class="mb-2 flex items-center gap-4">
                    <img src="<?= url('/media/logo/' . $branch['logo_path']) ?>" alt="" class="h-14 rounded border border-slate-200 bg-white object-contain p-1">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remove_logo" value="1" class="h-4 w-4 rounded border-slate-300"> Remove logo
                    </label>
                </div>
            <?php endif; ?>
            <input type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp" class="block text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:text-slate-700">
            <p class="hint">PNG, JPG or WEBP, max 2 MB. Empty = use the shop logo from Settings.</p>
            <?= field_error('logo') ?>
        </div>
    </div>
    <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
        <a href="<?= url('/branches') ?>" class="btn-light">Cancel</a>
        <button class="btn-primary"><?= $isEdit ? 'Save changes' : 'Create branch' ?></button>
    </div>
</form>
