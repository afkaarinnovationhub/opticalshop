<?php
use App\Core\Auth;
use App\Core\Permission;
use App\Models\Branch;

$me = Auth::user();
$currentBranchId = Auth::branchId();
$branchOptions = Auth::isAdmin() ? Branch::options() : [];
$shopLogo = setting('shop_logo');
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">
<head>
    <?php include BASE_DIR . '/app/Views/partials/head.php'; ?>
</head>
<body class="h-full" x-data="{ sidebar: false }">
<div class="min-h-full">
    <!-- Mobile overlay -->
    <div x-show="sidebar" x-cloak @click="sidebar=false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>

    <!-- Sidebar -->
    <aside class="print:hidden fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-slate-900 transition-transform lg:translate-x-0"
           :class="sidebar ? 'translate-x-0' : '-translate-x-full'">
        <a href="<?= url('/') ?>" class="flex h-16 items-center gap-3 border-b border-white/10 px-5">
            <?php if ($shopLogo): ?>
                <img src="<?= url('/media/logo/' . $shopLogo) ?>" alt="" class="h-9 w-9 rounded-lg bg-white object-contain p-0.5">
            <?php else: ?>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-600 text-sm font-bold text-white">MWO</span>
            <?php endif; ?>
            <span class="text-sm font-semibold leading-tight text-white"><?= e(setting('shop_name', 'MWO Optical')) ?></span>
        </a>
        <?php include BASE_DIR . '/app/Views/partials/sidebar.php'; ?>
        <div class="border-t border-white/10 p-4 text-xs text-slate-400">
            <div class="font-medium text-slate-200"><?= e($me['full_name']) ?></div>
            <div><?= e(Permission::ROLES[$me['role']] ?? $me['role']) ?> · <?= e($me['branch_name']) ?></div>
        </div>
    </aside>

    <!-- Main column -->
    <div class="lg:pl-64 print:pl-0">
        <header class="print:hidden sticky top-0 z-20 flex h-16 items-center gap-4 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6">
            <button type="button" class="lg:hidden text-slate-600" @click="sidebar=true" aria-label="Open menu">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <div class="flex-1 min-w-0">
                <?php if (Auth::isAdmin()): ?>
                    <form method="post" action="<?= url('/switch-branch') ?>" class="flex items-center gap-2">
                        <?= csrf_field() ?>
                        <label for="branch-switch" class="hidden text-xs font-medium text-slate-500 sm:block">Branch</label>
                        <select id="branch-switch" name="branch_id" class="input !w-auto !py-1.5" onchange="this.form.submit()">
                            <option value="0" <?= $currentBranchId === null ? 'selected' : '' ?>>All branches</option>
                            <?php foreach ($branchOptions as $id => $name): ?>
                                <option value="<?= (int) $id ?>" <?= $currentBranchId === (int) $id ? 'selected' : '' ?>><?= e($name) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <noscript><button class="btn-light btn-sm">Switch</button></noscript>
                    </form>
                <?php else: ?>
                    <span class="text-sm font-medium text-slate-600"><?= e($me['branch_name']) ?></span>
                <?php endif; ?>
            </div>

            <div class="relative" x-data="{ open: false }" @click.outside="open=false">
                <button type="button" @click="open=!open" class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-slate-700 hover:bg-slate-100">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-100 font-semibold text-brand-700">
                        <?= e(mb_strtoupper(mb_substr($me['full_name'], 0, 1))) ?>
                    </span>
                    <span class="hidden sm:block"><?= e($me['full_name']) ?></span>
                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="open" x-cloak class="absolute right-0 mt-2 w-48 rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                    <a href="<?= url('/profile/password') ?>" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Change password</a>
                    <form method="post" action="<?= url('/logout') ?>">
                        <?= csrf_field() ?>
                        <button class="block w-full px-4 py-2 text-left text-sm text-red-600 hover:bg-slate-50">Log out</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="p-4 sm:p-6">
            <?php include BASE_DIR . '/app/Views/partials/flash.php'; ?>
            <?= $content ?>
        </main>
    </div>
</div>
<style>[x-cloak]{display:none!important}</style>
</body>
</html>
