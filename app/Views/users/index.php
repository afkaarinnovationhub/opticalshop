<?php
use App\Core\Permission;
$roleBadge = ['admin' => 'badge-purple', 'doctor' => 'badge-blue', 'cashier' => 'badge-yellow'];
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Users</h1>
        <p class="text-sm text-slate-500">Staff accounts. Each user works in one branch.</p>
    </div>
    <a href="<?= url('/users/create') ?>" class="btn-primary">+ New user</a>
</div>

<form method="get" action="<?= url('/users') ?>" class="card card-body mb-4 flex flex-wrap items-end gap-3">
    <div class="flex-1 min-w-[12rem]">
        <label class="label" for="q">Search</label>
        <input class="input" id="q" name="q" value="<?= e($filter['q']) ?>" placeholder="Name, username or phone">
    </div>
    <div>
        <label class="label" for="branch">Branch</label>
        <select class="input" id="branch" name="branch">
            <option value="">All branches</option>
            <?php foreach ($branches as $id => $name): ?>
                <option value="<?= (int) $id ?>" <?= (int) $filter['branch'] === (int) $id ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="label" for="role">Role</label>
        <select class="input" id="role" name="role">
            <option value="">All roles</option>
            <?php foreach (Permission::ROLES as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= $filter['role'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn-light">Filter</button>
</form>

<div class="card overflow-x-auto">
    <table class="table">
        <thead>
        <tr><th>Name</th><th>Username</th><th>Role</th><th>Branch</th><th>Phone</th><th>Last login</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (!$users): ?>
            <tr><td colspan="8" class="py-8 text-center text-slate-400">No users found.</td></tr>
        <?php endif; ?>
        <?php foreach ($users as $u): ?>
            <tr>
                <td class="font-medium text-slate-800"><?= e($u['full_name']) ?></td>
                <td class="font-mono text-xs"><?= e($u['username']) ?></td>
                <td><span class="<?= $roleBadge[$u['role']] ?? 'badge-gray' ?>"><?= e(Permission::ROLES[$u['role']] ?? $u['role']) ?></span></td>
                <td><?= e($u['branch_name']) ?></td>
                <td><?= e($u['phone']) ?></td>
                <td class="text-xs text-slate-500"><?= $u['last_login_at'] ? e(format_datetime($u['last_login_at'])) : 'Never' ?></td>
                <td>
                    <?php if (!$u['active']): ?><span class="badge-gray">Disabled</span>
                    <?php elseif ($u['locked_until'] && strtotime($u['locked_until']) > time()): ?><span class="badge-red">Locked</span>
                    <?php else: ?><span class="badge-green">Active</span><?php endif; ?>
                </td>
                <td class="text-right"><a href="<?= url('/users/' . (int) $u['id'] . '/edit') ?>" class="btn-light btn-sm">Edit</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
