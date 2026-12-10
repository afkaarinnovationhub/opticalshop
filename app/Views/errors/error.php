<div class="mx-auto max-w-lg py-16 text-center">
    <div class="text-6xl font-bold text-slate-300"><?= (int) $code ?></div>
    <h1 class="mt-4 text-xl font-semibold text-slate-800"><?= e($title) ?></h1>
    <p class="mt-2 text-slate-500"><?= e($message) ?></p>
    <a href="<?= url('/') ?>" class="btn-primary mt-6">Back to dashboard</a>
</div>
