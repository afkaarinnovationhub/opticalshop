<?php
/**
 * Role-based sidebar. Each item declares the permission it needs (same keys
 * the router enforces).
 */
$icons = [
    'home'     => 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10',
    'users'    => 'M17 20h5v-2a4 4 0 00-5-3.87M9 20H4v-2a4 4 0 015-3.87m6-4.13a4 4 0 11-8 0 4 4 0 018 0zm6 2a3 3 0 11-6 0 3 3 0 016 0z',
    'eye'      => 'M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.46 12C3.73 7.94 7.52 5 12 5s8.27 2.94 9.54 7c-1.27 4.06-5.06 7-9.54 7S3.73 16.06 2.46 12z',
    'cart'     => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.3 2.3c-.6.6-.2 1.7.7 1.7H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
    'cash'     => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
    'tool'     => 'M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z',
    'box'      => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
    'chart'    => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
    'building' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
    'user'     => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
    'cog'      => 'M10.3 4.3c.4-1.7 2.9-1.7 3.4 0a1.7 1.7 0 002.6 1.1c1.5-.9 3.3.8 2.4 2.4a1.7 1.7 0 001 2.5c1.8.5 1.8 3 0 3.4a1.7 1.7 0 00-1 2.6c.9 1.5-.9 3.3-2.4 2.4a1.7 1.7 0 00-2.6 1c-.5 1.8-3 1.8-3.4 0a1.7 1.7 0 00-2.6-1c-1.5.9-3.3-.9-2.4-2.4a1.7 1.7 0 00-1-2.6c-1.8-.4-1.8-2.9 0-3.4a1.7 1.7 0 001-2.5c-.9-1.6.9-3.3 2.4-2.4 1 .6 2.3.1 2.6-1.1zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
    'list'     => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
];

$icons += [
    'download' => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4',
    'upload'   => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12',
    'switch'   => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
    'alert'    => 'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z',
    'tag'      => 'M7 7h.01M7 3h5c.51 0 1.02.2 1.41.59l7 7a2 2 0 010 2.82l-7 7a2 2 0 01-2.82 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z',
    'sliders'  => 'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4',
];

$groups = [
    'Main' => [
        ['Dashboard',      '/',              'dashboard.view',   'home'],
        ['Customers',      '/customers',     'customers.view',   'users'],
        ['Exams',      '/exams',         'exams.view',       'eye'],
    ],
    'Sales' => [
        ['POS',            '/pos',           'pos.use',          'cart'],
        ['Receive Balance','/payments',      'payments.receive', 'cash'],
        ['Sales',          '/sales',         'pos.use',          'list'],
        ['Job Orders',     '/job-orders',    'joborders.view',   'tool'],
    ],
    'Inventory' => [
        ['Products & Stock','/products',     'stock.view',       'box'],
        ['Receive Goods',  '/stock/in',      'stock.in',         'download'],
        ['Adjust Stock',   '/stock/adjust',  'stock.adjust',     'sliders'],
        ['Stock Movements','/stock/movements','stock.view',      'switch'],
        ['Low Stock',      '/stock/low',     'stock.view',       'alert'],
        ['Categories',     '/categories',    'products.manage',  'tag'],
        ['Import CSV',     '/import',        'import.run',       'upload'],
    ],
    'Suppliers' => [
        ['Suppliers',      '/suppliers',     'suppliers.manage', 'building'],
        ['Purchase Invoices','/purchases',   'suppliers.manage', 'list'],
    ],
    'Admin' => [
        ['Reports',        '/reports',       'reports.view',     'chart'],
        ['Branches',       '/branches',      'branches.manage',  'building'],
        ['Users',          '/users',         'users.manage',     'user'],
        ['Settings',       '/settings',      'settings.manage',  'cog'],
        ['Audit Log',      '/audit',         'audit.view',       'list'],
    ],
];

// Every section stays open: nothing is hidden behind a click. A long menu
// (Admin) scrolls smoothly inside the sidebar; the page itself never moves.
$navGroups = [];
foreach ($groups as $group => $items) {
    $visible = array_values(array_filter($items, fn ($i) => can($i[2])));
    if ($visible) {
        $navGroups[$group] = $visible;
    }
}
?>
<nav class="nav-scroll flex-1 overflow-y-auto overscroll-contain px-4 py-6" aria-label="Main navigation"
     x-init="$el.querySelector('.nav-link-active')?.scrollIntoView({ block: 'center' })">
    <?php $first = true; foreach ($navGroups as $group => $visible): ?>
        <section class="<?= $first ? '' : 'mt-6 border-t border-white/[0.06] pt-6' ?>">
            <h3 class="nav-group"><?= e($group) ?></h3>
            <ul class="mt-2 space-y-1">
                <?php foreach ($visible as $item):
                    [$label, $path, , $icon] = $item;
                    $isActive = is_active_path($path); ?>
                    <li>
                        <a href="<?= url($path) ?>" class="nav-link <?= $isActive ? 'nav-link-active' : '' ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                            <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="<?= $icons[$icon] ?>"/></svg>
                            <span class="truncate"><?= e($label) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php $first = false; endforeach; ?>
</nav>
