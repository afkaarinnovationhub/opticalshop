<?php use App\Models\Customer; ?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Customers</h1>
        <p class="text-sm text-slate-500">Search by phone, name or customer code (e.g. C-000123).</p>
    </div>
    <?php if (can('customers.create')): ?>
        <a href="<?= url('/customers/create') ?>" data-modal class="btn-primary">+ New customer</a>
    <?php endif; ?>
</div>

<form method="get" action="<?= url('/customers') ?>" class="card card-body mb-4 flex gap-3">
    <input class="input" name="q" value="<?= e($q) ?>" placeholder="Phone, name or code…" autofocus>
    <button class="btn-primary">Search</button>
    <?php if ($q !== ''): ?><a href="<?= url('/customers') ?>" class="btn-light">Clear</a><?php endif; ?>
</form>

<div class="card overflow-x-auto">
    <table class="table">
        <thead>
        <tr><th>Code</th><th>Name</th><th>Phone</th><th>Gender / Age</th><th>Last exam</th><th>Registered</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (!$customers): ?>
            <tr><td colspan="7" class="py-10 text-center text-slate-400">
                <?php if ($q !== ''): ?>
                    No customer matches “<?= e($q) ?>”.
                    <?php if (can('customers.create')): ?>
                        <?php $isPhone = (bool) preg_match('/^[\d\s+\-]{5,}$/', $q); ?>
                        <a class="text-brand-600 hover:underline" data-modal href="<?= e(url('/customers/create', $isPhone ? ['phone' => $q] : ['name' => $q])) ?>">Register a new customer</a>
                    <?php endif; ?>
                <?php else: ?>
                    No customers yet.
                <?php endif; ?>
            </td></tr>
        <?php endif; ?>
        <?php foreach ($customers as $c): $age = customer_age($c); ?>
            <tr class="cursor-pointer" onclick="if(!event.target.closest('a'))location.href='<?= customer_url((int) $c['id']) ?>'">
                <td class="font-mono text-xs text-slate-500"><?= e($c['customer_code']) ?></td>
                <td class="font-medium text-slate-800"><a href="<?= customer_url((int) $c['id']) ?>" class="hover:text-brand-600"><?= e($c['full_name']) ?></a></td>
                <td><?= e($c['phone']) ?><?= $c['phone2'] ? '<span class="text-slate-400"> · ' . e($c['phone2']) . '</span>' : '' ?></td>
                <td><?= e(implode(' · ', array_filter([Customer::GENDERS[$c['gender']] ?? '', $age !== null ? $age . ' yrs' : '']))) ?></td>
                <td><?= $c['last_exam'] ? e(format_date($c['last_exam'])) : '<span class="text-slate-400">—</span>' ?></td>
                <td class="text-xs text-slate-500"><?= e(format_date($c['created_at'])) ?><br><?= e($c['branch_name']) ?></td>
                <td class="text-right whitespace-nowrap">
                    <?php if (can('exams.manage')): ?>
                        <a href="<?= url('/exams/create', ['customer_id' => (int) $c['id']]) ?>" data-modal class="btn-light btn-sm">New exam</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php include BASE_DIR . '/app/Views/partials/pagination.php'; ?>
</div>
