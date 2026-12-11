<?php
use App\Core\Session;
use App\Models\Customer;

$isEdit = $customer !== null;
$v = fn (string $k, $d = '') => old($k, $customer[$k] ?? ($prefill[$k] ?? $d));
$action = $isEdit ? url('/customers/' . (int) $customer['id']) : url('/customers');
$dupes = Session::getFlash('duplicates', []);
$back = $isEdit ? customer_url((int) $customer['id']) : url('/customers');
?>
<div class="mb-6" data-modal-head>
    <a href="<?= $back ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; <?= $isEdit ? e($customer['full_name']) : 'Customers' ?></a>
    <h1 class="page-title mt-1"><?= $isEdit ? 'Edit customer <span class="ml-1 font-mono text-sm font-normal text-slate-400">' . e($customer['customer_code']) . '</span>' : 'Register customer' ?></h1>
    <p class="mt-1 text-sm text-slate-500" data-modal-sub><?= $isEdit ? 'Update the customer\'s details.' : 'Add a new customer. Fields marked * are required.' ?></p>
</div>

<form method="post" action="<?= $action ?>" class="card max-w-3xl" data-enter-next data-modal-plain data-modal-size="md">
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">

    <?php if ($dupes): ?>
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <div class="font-medium">Already registered with this phone:</div>
            <ul class="mt-2 space-y-1">
                <?php foreach ($dupes as $d): ?>
                    <li><a class="text-brand-700 hover:underline" href="<?= customer_url((int) $d['id']) ?>"><?= e($d['customer_code']) ?> — <?= e($d['full_name']) ?></a> (<?= e($d['phone']) ?>)</li>
                <?php endforeach; ?>
            </ul>
            <label class="mt-3 inline-flex items-center gap-2">
                <input type="checkbox" name="confirm_duplicate" value="1" class="h-4 w-4 rounded border-amber-400">
                Register anyway (different person, e.g. family member)
            </label>
        </div>
    <?php endif; ?>

    <div class="card-body grid gap-x-4 gap-y-5 sm:grid-cols-6">
        <div class="sm:col-span-6">
            <label class="label" for="full_name">Full name *</label>
            <input class="<?= input_class('full_name') ?>" id="full_name" name="full_name" value="<?= e($v('full_name')) ?>" required maxlength="150" autofocus>
            <?= field_error('full_name') ?>
        </div>
        <div class="sm:col-span-3">
            <label class="label" for="phone">Phone *</label>
            <input class="<?= input_class('phone') ?>" id="phone" name="phone" type="tel" value="<?= e($v('phone')) ?>" required maxlength="30" placeholder="061xxxxxxx">
            <?= field_error('phone') ?>
        </div>
        <div class="sm:col-span-3">
            <label class="label" for="phone2">Alternative phone</label>
            <input class="<?= input_class('phone2') ?>" id="phone2" name="phone2" type="tel" value="<?= e($v('phone2')) ?>" maxlength="30">
            <?= field_error('phone2') ?>
        </div>
        <div class="sm:col-span-2">
            <label class="label" for="gender">Gender</label>
            <select class="<?= input_class('gender') ?>" id="gender" name="gender">
                <option value="">Select…</option>
                <?php foreach (Customer::GENDERS as $k => $label): ?>
                    <option value="<?= e($k) ?>" <?= $v('gender') === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error('gender') ?>
        </div>
            <div class="sm:col-span-2">
                <label class="label" for="age">Age</label>
                <input class="<?= input_class('age') ?>" id="age" name="age" type="number" min="0" max="120" value="<?= e($isEdit && $customer['date_of_birth'] ? '' : $v('age')) ?>">
                <?= field_error('age') ?>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="date_of_birth">Date of birth <span class="font-normal text-slate-400">(or age)</span></label>
                <input class="<?= input_class('date_of_birth') ?>" id="date_of_birth" name="date_of_birth" type="date" max="<?= date('Y-m-d') ?>" value="<?= e($v('date_of_birth')) ?>">
                <?= field_error('date_of_birth') ?>
            </div>
        <div class="sm:col-span-6">
            <label class="label" for="address">Address</label>
            <input class="<?= input_class('address') ?>" id="address" name="address" value="<?= e($v('address')) ?>" maxlength="255" placeholder="District, area">
            <?= field_error('address') ?>
        </div>
        <div class="sm:col-span-6">
            <label class="label" for="notes">Notes</label>
            <textarea class="<?= input_class('notes') ?>" id="notes" name="notes" rows="3" maxlength="2000" placeholder="Anything useful to remember about this customer"><?= e($v('notes')) ?></textarea>
            <?= field_error('notes') ?>
        </div>
    </div>
    <div class="form-footer flex flex-wrap justify-end gap-2 border-t border-slate-200 px-5 py-4">
        <?php /* Primary button first in the DOM so Enter uses it; `order` puts it last visually. */ ?>
        <button class="btn-primary order-last"><?= $isEdit ? 'Save changes' : ($next === 'exam' ? 'Save & start exam' : 'Register customer') ?></button>
        <a href="<?= $back ?>" class="btn-light" data-modal-close>Cancel</a>
        <?php if (!$isEdit && can('exams.manage') && $next !== 'exam'): ?>
            <button class="btn-light" name="next" value="exam">Save &amp; start exam</button>
        <?php endif; ?>
    </div>
</form>
