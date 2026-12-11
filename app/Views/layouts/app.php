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
<html lang="en" class="h-full bg-slate-50">
<head>
    <?php include BASE_DIR . '/app/Views/partials/head.php'; ?>
</head>
<body class="h-full" x-data="{ sidebar: false }">
<div class="min-h-full">
    <!-- Mobile overlay -->
    <div x-show="sidebar" x-cloak @click="sidebar=false" class="fixed inset-0 z-30 bg-black/40 backdrop-blur-sm lg:hidden"></div>

    <!-- Sidebar -->
    <aside class="print:hidden fixed inset-y-0 left-0 z-40 flex w-[272px] flex-col bg-slate-950 transition-transform lg:translate-x-0"
           :class="sidebar ? 'translate-x-0' : '-translate-x-full'">
        <a href="<?= url('/') ?>" class="flex h-[72px] shrink-0 items-center gap-3 border-b border-white/[0.06] px-6">
            <?php if ($shopLogo): ?>
                <img src="<?= url('/media/logo/' . $shopLogo) ?>" alt="" class="h-9 w-9 shrink-0 rounded-lg bg-white object-contain p-0.5">
            <?php else: ?>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-[13px] font-bold tracking-tight text-slate-950">OS</span>
            <?php endif; ?>
            <span class="min-w-0">
                <span class="line-clamp-2 text-[14px] font-semibold leading-[18px] tracking-tight text-white"><?= e(setting('shop_name', 'Optical Shop')) ?></span>
                <span class="mt-0.5 block text-[12px] leading-4 text-slate-500">Management System</span>
            </span>
        </a>
        <?php include BASE_DIR . '/app/Views/partials/sidebar.php'; ?>
        <div class="shrink-0 border-t border-white/[0.06] px-4 py-4">
            <div class="flex items-center gap-3 rounded-lg px-2 py-1.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/10 text-[13px] font-semibold text-white">
                    <?= e(mb_strtoupper(mb_substr($me['full_name'], 0, 1))) ?>
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-[13px] font-medium leading-5 text-white"><?= e($me['full_name']) ?></span>
                    <span class="block truncate text-[12px] leading-4 text-slate-500"><?= e(Permission::ROLES[$me['role']] ?? $me['role']) ?></span>
                </span>
            </div>
        </div>
    </aside>

    <!-- Main column -->
    <div class="lg:pl-[272px] print:pl-0">
        <header class="print:hidden sticky top-0 z-20 flex h-[72px] items-center gap-4 border-b border-slate-200/80 bg-white/80 px-4 backdrop-blur-md sm:px-6 lg:px-8">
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
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-900 text-xs font-semibold text-white">
                        <?= e(mb_strtoupper(mb_substr($me['full_name'], 0, 1))) ?>
                    </span>
                    <span class="hidden sm:block"><?= e($me['full_name']) ?></span>
                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="open" x-cloak class="absolute right-0 mt-2 w-60 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-lg">
                    <div class="border-b border-slate-100 px-4 py-3">
                        <div class="text-sm font-medium text-slate-900"><?= e($me['full_name']) ?></div>
                        <div class="mt-0.5 text-xs text-slate-500"><?= e(Permission::ROLES[$me['role']] ?? $me['role']) ?> · <?= e($me['branch_name']) ?></div>
                    </div>
                    <a href="<?= url('/profile/password') ?>" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Change password</a>
                    <form method="post" action="<?= url('/logout') ?>">
                        <?= csrf_field() ?>
                        <button class="block w-full px-4 py-2 text-left text-sm text-red-600 hover:bg-slate-50">Log out</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-[1600px] p-4 sm:p-6 lg:p-8">
            <?php include BASE_DIR . '/app/Views/partials/flash.php'; ?>
            <?= $content ?>
        </main>
    </div>
</div>
<?php if ($receipt = App\Core\Session::getFlash('receipt')): ?>
<script>window.addEventListener('load', function () { Modal.receipt(<?= (int) $receipt['id'] ?>, <?= json_encode(['title' => $receipt['title'] ?? 'Receipt', 'autoprint' => !empty($receipt['autoprint']), 'newSale' => !empty($receipt['newSale'])], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>); });</script>
<?php endif; ?>
<style>[x-cloak]{display:none!important}.nav-scroll{scroll-behavior:smooth;-webkit-mask-image:linear-gradient(to bottom,transparent 0,#000 20px,#000 calc(100% - 28px),transparent 100%);mask-image:linear-gradient(to bottom,transparent 0,#000 20px,#000 calc(100% - 28px),transparent 100%);scrollbar-width:thin;scrollbar-color:transparent transparent;transition:scrollbar-color .3s}.nav-scroll:hover{scrollbar-color:rgba(255,255,255,.18) transparent}.nav-scroll::-webkit-scrollbar{width:6px}.nav-scroll::-webkit-scrollbar-track{background:transparent}.nav-scroll::-webkit-scrollbar-thumb{background:transparent;border-radius:9999px}.nav-scroll:hover::-webkit-scrollbar-thumb{background:rgba(255,255,255,.18)}@media (prefers-reduced-motion:reduce){.nav-scroll{scroll-behavior:auto}}</style>
</body>
</html>
