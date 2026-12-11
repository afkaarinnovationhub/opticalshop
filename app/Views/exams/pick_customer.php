<?php $isPhone = (bool) preg_match('/^[\d\s+\-]{5,}$/', $q); ?>
<div class="mb-6" data-modal-head>
    <a href="<?= url('/exams') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Exams</a>
    <h1 class="page-title mt-1">New exam</h1>
    <p class="mt-1 text-sm text-slate-500" data-modal-sub>Choose the customer to examine.</p>
</div>

<div class="max-w-2xl space-y-5" data-modal-plain data-modal-size="md">
    <form method="get" action="<?= url('/exams/create') ?>" class="flex gap-2">
        <div class="relative flex-1">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
            <input class="input pl-9" name="q" value="<?= e($q) ?>" placeholder="Phone, name or customer code…" autofocus>
        </div>
        <button class="btn-primary">Search</button>
    </form>

    <div>
        <div class="mb-2 flex items-center justify-between">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500"><?= $q !== '' ? 'Results for “' . e($q) . '”' : 'Recent customers' ?></h2>
            <?php if ($q !== ''): ?><a href="<?= url('/exams/create') ?>" class="text-xs font-medium text-slate-500 hover:text-slate-900">Clear</a><?php endif; ?>
        </div>
        <div class="overflow-hidden rounded-xl border border-slate-200">
            <?php if (!$customers): ?>
                <p class="px-5 py-8 text-center text-sm text-slate-500"><?= $q !== '' ? 'No customer found.' : 'No customers yet.' ?></p>
            <?php endif; ?>
            <ul class="divide-y divide-slate-100">
                <?php foreach ($customers as $c): ?>
                    <li>
                        <a href="<?= url('/exams/create', ['customer_id' => (int) $c['id']]) ?>" class="group flex items-center gap-3 px-4 py-3 transition-colors hover:bg-slate-50">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-semibold text-slate-700 group-hover:bg-slate-900 group-hover:text-white">
                                <?= e(mb_strtoupper(mb_substr($c['full_name'], 0, 1))) ?>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-medium text-slate-900"><?= e($c['full_name']) ?></span>
                                <span class="block text-xs text-slate-500"><?= e($c['customer_code']) ?> · <?= e($c['phone']) ?><?= $c['last_exam'] ? ' · Last exam ' . e(format_date($c['last_exam'])) : '' ?></span>
                            </span>
                            <svg class="h-4 w-4 shrink-0 text-slate-300 transition-colors group-hover:text-slate-900" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <?php if (can('customers.create')): ?>
        <a href="<?= e(url('/customers/create', array_filter(['next' => 'exam', 'phone' => $isPhone ? $q : null, 'name' => (!$isPhone && $q !== '') ? $q : null]))) ?>"
           class="flex items-center gap-3 rounded-xl border border-dashed border-slate-300 px-4 py-3 text-sm transition-colors hover:border-slate-900 hover:bg-slate-50">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-slate-300 text-slate-600">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
            </span>
            <span>
                <span class="block font-medium text-slate-900">New patient</span>
                <span class="block text-xs text-slate-500">Register the customer, then start the exam</span>
            </span>
        </a>
    <?php endif; ?>
</div>
