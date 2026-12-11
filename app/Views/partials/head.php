<?php
/**
 * Shared <head> assets. Uses the compiled Tailwind file when present
 * (public/assets/css/app.css, built with the Tailwind CLI - see README),
 * otherwise falls back to the Tailwind Play CDN for development.
 */
$compiled = BASE_DIR . '/public/assets/css/app.css';
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="<?= asset('assets/img/favicon.svg') ?>" type="image/svg+xml">
<meta name="app-base" content="<?= e(config('app.base_path')) ?>">
<meta name="csrf-token" content="<?= e(App\Core\Csrf::token()) ?>">
<title><?= e(($title ?? '') ? $title . ' · ' : '') ?><?= e(setting('shop_name', config('app.name'))) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<?php if (is_file($compiled)): ?>
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>?v=<?= filemtime($compiled) ?>">
<?php else: ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="<?= asset('assets/js/tailwind-theme.js') ?>?v=<?= filemtime(BASE_DIR . '/public/assets/js/tailwind-theme.js') ?>"></script>
    <style type="text/tailwindcss">
        <?= file_get_contents(BASE_DIR . '/resources/css/components.css') ?>
    </style>
<?php endif; ?>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
<script defer src="<?= asset('assets/js/app.js') ?>?v=<?= filemtime(BASE_DIR . '/public/assets/js/app.js') ?>"></script>
<script defer src="<?= asset('assets/js/modal.js') ?>?v=<?= filemtime(BASE_DIR . '/public/assets/js/modal.js') ?>"></script>
