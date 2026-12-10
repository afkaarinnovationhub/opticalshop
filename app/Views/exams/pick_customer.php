<div class="mb-6">
    <a href="<?= url('/exams') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Eye exams</a>
    <h1 class="page-title mt-1">New eye exam — choose customer</h1>
</div>

<div class="max-w-3xl space-y-4">
    <form method="get" action="<?= url('/exams/create') ?>" class="card card-body flex gap-3">
        <input class="input" name="q" value="<?= e($q) ?>" placeholder="Phone, name or customer code…" autofocus>
        <button class="btn-primary">Search</button>
    </form>

    <?php if ($q !== ''): ?>
        <div class="card divide-y divide-slate-100">
            <?php if (!$customers): ?>
                <p class="px-5 py-6 text-center text-sm text-slate-400">No customer found for “<?= e($q) ?>”.</p>
            <?php endif; ?>
            <?php foreach ($customers as $c): ?>
                <a href="<?= url('/exams/create', ['customer_id' => (int) $c['id']]) ?>" class="flex items-center justify-between gap-4 px-5 py-3 hover:bg-slate-50">
                    <div>
                        <div class="font-medium text-slate-800"><?= e($c['full_name']) ?></div>
                        <div class="text-xs text-slate-500"><?= e($c['customer_code']) ?> · <?= e($c['phone']) ?></div>
                    </div>
                    <span class="text-sm text-brand-600">Select &rarr;</span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (can('customers.create')): ?>
        <?php $isPhone = (bool) preg_match('/^[\d\s+\-]{5,}$/', $q); ?>
        <p class="text-sm text-slate-500">New patient?
            <a class="text-brand-600 hover:underline" href="<?= e(url('/customers/create', array_filter(['next' => 'exam', 'phone' => $isPhone ? $q : null, 'name' => (!$isPhone && $q !== '') ? $q : null]))) ?>">Register customer and start exam</a>
        </p>
    <?php endif; ?>
</div>
