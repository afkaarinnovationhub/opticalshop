<?php use App\Core\Auth; ?>
<div class="mb-6">
    <h1 class="page-title">Reports</h1>
    <p class="text-sm text-slate-500"><?= Auth::isAdmin() ? 'Choose any branch or all branches inside each report.' : 'Reports show your branch only.' ?> Every report can be exported to CSV (Excel).</p>
</div>
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    <?php foreach ($reports as $key => [$title, $desc]): ?>
        <a href="<?= url('/reports/' . $key) ?>" class="card card-body block transition hover:border-brand-300 hover:shadow">
            <div class="font-semibold text-slate-800"><?= e($title) ?></div>
            <p class="mt-1 text-sm text-slate-500"><?= e($desc) ?></p>
        </a>
    <?php endforeach; ?>
    <?php if (can('audit.view')): ?>
        <a href="<?= url('/audit') ?>" class="card card-body block transition hover:border-brand-300 hover:shadow">
            <div class="font-semibold text-slate-800">Audit log</div>
            <p class="mt-1 text-sm text-slate-500">Logins, voids, stock adjustments, price changes, user changes, job status changes.</p>
        </a>
    <?php endif; ?>
</div>
