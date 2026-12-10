<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Branches</h1>
        <p class="text-sm text-slate-500">Each branch has its own stock, invoice numbers and staff.</p>
    </div>
    <a href="<?= url('/branches/create') ?>" class="btn-primary">+ New branch</a>
</div>

<div class="card overflow-x-auto">
    <table class="table">
        <thead>
        <tr>
            <th>Branch</th><th>Invoice prefix</th><th>Phones</th><th>Address</th><th>Users</th><th>Status</th><th></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($branches as $b): ?>
            <tr>
                <td>
                    <div class="flex items-center gap-3">
                        <?php if ($b['logo_path']): ?>
                            <img src="<?= url('/media/logo/' . $b['logo_path']) ?>" alt="" class="h-8 w-8 rounded object-contain">
                        <?php endif; ?>
                        <span class="font-medium text-slate-800"><?= e($b['name']) ?></span>
                    </div>
                </td>
                <td><span class="font-mono text-xs"><?= e($b['code']) ?></span></td>
                <td><?= e(implode(' / ', array_filter([$b['phone'], $b['phone2']]))) ?></td>
                <td class="max-w-xs truncate"><?= e($b['address']) ?></td>
                <td><?= (int) $b['user_count'] ?></td>
                <td><?= $b['active'] ? '<span class="badge-green">Active</span>' : '<span class="badge-gray">Inactive</span>' ?></td>
                <td class="text-right"><a href="<?= url('/branches/' . (int) $b['id'] . '/edit') ?>" class="btn-light btn-sm">Edit</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
