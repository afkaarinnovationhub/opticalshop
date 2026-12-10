<?php
use App\Core\Auth;
use App\Core\Permission;

$isEdit = $user !== null;
$v = fn (string $k, $d = '') => old($k, $user[$k] ?? $d);
$action = $isEdit ? url('/users/' . (int) $user['id']) : url('/users');
$defaultBranch = Auth::branchId() ?? array_key_first($branches);
?>
<div class="mb-6">
    <a href="<?= url('/users') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Users</a>
    <h1 class="page-title mt-1"><?= $isEdit ? 'Edit user: ' . e($user['full_name']) : 'New user' ?></h1>
</div>

<form method="post" action="<?= $action ?>" class="card max-w-3xl" autocomplete="off">
    <?= csrf_field() ?>
    <div class="card-body grid gap-5 sm:grid-cols-2">
        <div>
            <label class="label" for="full_name">Full name *</label>
            <input class="<?= input_class('full_name') ?>" id="full_name" name="full_name" value="<?= e($v('full_name')) ?>" required maxlength="150" autofocus>
            <?= field_error('full_name') ?>
        </div>
        <div>
            <label class="label" for="username">Username *</label>
            <input class="<?= input_class('username', 'font-mono') ?>" id="username" name="username" value="<?= e($v('username')) ?>" required maxlength="50" autocomplete="off">
            <p class="hint">Letters, numbers, dots, dashes. Used to log in.</p>
            <?= field_error('username') ?>
        </div>
        <div>
            <label class="label" for="role">Role *</label>
            <select class="<?= input_class('role') ?>" id="role" name="role" required>
                <?php foreach (Permission::ROLES as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $v('role', 'cashier') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error('role') ?>
        </div>
        <div>
            <label class="label" for="branch_id">Branch *</label>
            <select class="<?= input_class('branch_id') ?>" id="branch_id" name="branch_id" required>
                <?php foreach ($branches as $id => $name): ?>
                    <option value="<?= (int) $id ?>" <?= (int) $v('branch_id', $defaultBranch) === (int) $id ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error('branch_id') ?>
        </div>
        <div>
            <label class="label" for="phone">Phone</label>
            <input class="<?= input_class('phone') ?>" id="phone" name="phone" value="<?= e($v('phone')) ?>" maxlength="30">
            <?= field_error('phone') ?>
        </div>
        <div class="flex items-end pb-2">
            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="active" value="1" class="h-4 w-4 rounded border-slate-300" <?= $v('active', 1) ? 'checked' : '' ?>>
                Account is active
            </label>
            <?= field_error('active') ?>
        </div>

        <div class="sm:col-span-2 border-t border-slate-200 pt-5">
            <h2 class="text-sm font-semibold text-slate-800"><?= $isEdit ? 'Reset password' : 'Password' ?></h2>
            <?php if ($isEdit): ?><p class="hint">Leave empty to keep the current password.</p><?php endif; ?>
        </div>
        <div>
            <label class="label" for="password">Password <?= $isEdit ? '' : '*' ?></label>
            <input class="<?= input_class('password') ?>" type="password" id="password" name="password" minlength="8" <?= $isEdit ? '' : 'required' ?> autocomplete="new-password">
            <p class="hint">At least 8 characters.</p>
            <?= field_error('password') ?>
        </div>
        <div>
            <label class="label" for="password_confirmation">Confirm password</label>
            <input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
        </div>
        <div class="sm:col-span-2">
            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="must_change_password" value="1" class="h-4 w-4 rounded border-slate-300" <?= old('must_change_password', $isEdit ? 0 : 1) ? 'checked' : '' ?>>
                User must change this password at next login
            </label>
        </div>
    </div>
    <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
        <a href="<?= url('/users') ?>" class="btn-light">Cancel</a>
        <button class="btn-primary"><?= $isEdit ? 'Save changes' : 'Create user' ?></button>
    </div>
</form>
