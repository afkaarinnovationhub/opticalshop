<?php
$isEdit = $supplier !== null;
$v = fn (string $k, $d = '') => old($k, $supplier[$k] ?? $d);
$action = $isEdit ? url('/suppliers/' . (int) $supplier['id']) : url('/suppliers');
$back = $isEdit ? url('/suppliers/' . (int) $supplier['id']) : url('/suppliers');
?>
<div class="mb-6" data-modal-head>
    <a href="<?= $back ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Suppliers</a>
    <h1 class="page-title mt-1"><?= $isEdit ? 'Edit supplier' : 'New supplier' ?></h1>
</div>

<form method="post" action="<?= $action ?>" class="card max-w-3xl" data-enter-next data-modal-plain data-modal-size="md">
    <?= csrf_field() ?>
    <div class="card-body grid gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label class="label" for="name">Supplier / company name *</label>
            <input class="<?= input_class('name') ?>" id="name" name="name" value="<?= e($v('name')) ?>" required maxlength="150" autofocus placeholder="e.g. Al-Noor Optical Trading">
            <?= field_error('name') ?>
        </div>
        <div>
            <label class="label" for="contact_person">Contact person</label>
            <input class="<?= input_class('contact_person') ?>" id="contact_person" name="contact_person" value="<?= e($v('contact_person')) ?>" maxlength="100">
        </div>
        <div>
            <label class="label" for="phone">Phone</label>
            <input class="<?= input_class('phone') ?>" id="phone" name="phone" type="tel" value="<?= e($v('phone')) ?>" maxlength="30">
            <?= field_error('phone') ?>
        </div>
        <div>
            <label class="label" for="phone2">Second phone</label>
            <input class="<?= input_class('phone2') ?>" id="phone2" name="phone2" type="tel" value="<?= e($v('phone2')) ?>" maxlength="30">
            <?= field_error('phone2') ?>
        </div>
        <div>
            <label class="label" for="email">Email</label>
            <input class="<?= input_class('email') ?>" id="email" name="email" type="email" value="<?= e($v('email')) ?>" maxlength="150">
            <?= field_error('email') ?>
        </div>
        <div class="sm:col-span-2">
            <label class="label" for="address">Address</label>
            <input class="<?= input_class('address') ?>" id="address" name="address" value="<?= e($v('address')) ?>" maxlength="255" placeholder="City, country">
        </div>
        <div class="sm:col-span-2">
            <label class="label" for="notes">Notes</label>
            <textarea class="<?= input_class('notes') ?>" id="notes" name="notes" rows="2" maxlength="2000" placeholder="Payment terms, bank details, what they supply…"><?= e($v('notes')) ?></textarea>
        </div>
        <?php if (!$isEdit): ?>
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 sm:col-span-2">
                <div class="text-sm font-semibold text-amber-900">Old debt (optional)</div>
                <p class="mb-3 text-xs text-amber-800">If you already owe this supplier money from before using this system, enter it here.</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="label" for="opening_balance">Amount you owe now ($)</label>
                        <input class="<?= input_class('opening_balance') ?>" id="opening_balance" name="opening_balance" type="number" step="0.01" min="0" value="<?= e(old('opening_balance', '')) ?>" placeholder="0.00">
                        <?= field_error('opening_balance') ?></div>
                    <div><label class="label" for="opening_date">Since date</label>
                        <input class="input" id="opening_date" name="opening_date" type="date" max="<?= date('Y-m-d') ?>" value="<?= e(old('opening_date', date('Y-m-d'))) ?>"></div>
                </div>
            </div>
        <?php else: ?>
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 sm:col-span-2">
                <input type="checkbox" name="active" value="1" class="h-4 w-4 rounded border-slate-300" <?= $v('active', 1) ? 'checked' : '' ?>> Supplier is active
            </label>
        <?php endif; ?>
    </div>
    <div class="form-footer flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
        <button class="btn-primary order-last"><?= $isEdit ? 'Save changes' : 'Add supplier' ?></button>
        <a href="<?= $back ?>" class="btn-light" data-modal-close>Cancel</a>
    </div>
</form>
