<?php $logo = setting('shop_logo'); ?>
<div class="text-center mb-8">
    <?php if ($logo): ?>
        <img src="<?= url('/media/logo/' . $logo) ?>" alt="" class="mx-auto h-16 w-auto">
    <?php else: ?>
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-950 text-lg font-bold tracking-tight text-white">OS</div>
    <?php endif; ?>
    <h1 class="mt-4 text-2xl font-semibold tracking-tight text-slate-900"><?= e(setting('shop_name', 'Optical Shop')) ?></h1>
    <p class="mt-1 text-sm text-slate-500">Optical Shop Management System</p>
</div>

<div class="card">
    <div class="card-body p-6">
        <?php include BASE_DIR . '/app/Views/partials/flash.php'; ?>
        <form method="post" action="<?= url('/login') ?>" class="space-y-4" autocomplete="on">
            <?= csrf_field() ?>
            <div>
                <label class="label" for="username">Username</label>
                <input class="input" id="username" name="username" value="<?= e(old('username')) ?>" required autofocus autocomplete="username">
            </div>
            <div>
                <label class="label" for="password">Password</label>
                <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
            </div>
            <button class="btn-primary w-full">Sign in</button>
        </form>
    </div>
</div>
<p class="mt-6 text-center text-xs text-slate-400">&copy; <?= date('Y') ?> <?= e(setting('shop_name', 'Optical Shop')) ?></p>
