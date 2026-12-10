<div class="mb-6">
    <h1 class="page-title">Change password</h1>
    <p class="text-sm text-slate-500">Use at least 8 characters. Don't reuse a password from another site.</p>
</div>

<form method="post" action="<?= url('/profile/password') ?>" class="card max-w-md">
    <?= csrf_field() ?>
    <div class="card-body space-y-4">
        <div>
            <label class="label" for="current_password">Current password</label>
            <input class="<?= input_class('current_password') ?>" type="password" id="current_password" name="current_password" required autofocus autocomplete="current-password">
            <?= field_error('current_password') ?>
        </div>
        <div>
            <label class="label" for="password">New password</label>
            <input class="<?= input_class('password') ?>" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
            <?= field_error('password') ?>
        </div>
        <div>
            <label class="label" for="password_confirmation">Confirm new password</label>
            <input class="input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
        </div>
    </div>
    <div class="flex justify-end border-t border-slate-200 px-5 py-4">
        <button class="btn-primary">Update password</button>
    </div>
</form>
