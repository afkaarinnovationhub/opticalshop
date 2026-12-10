<?php
/**
 * Layout for pages loaded inside the app modal (see public/assets/js/modal.js):
 * flash messages + page content only. The marker lets the script recognise a fragment.
 */
?>
<style>
    /* Inside the popup: no "back" links (use ✕ / Esc) and forms use the full width. */
    [data-modal-fragment] .back-link { display: none; }
    [data-modal-fragment] .max-w-3xl, [data-modal-fragment] .max-w-4xl { max-width: none; }
</style>
<div data-modal-fragment data-title="<?= e($title ?? '') ?>">
    <?php include BASE_DIR . '/app/Views/partials/flash.php'; ?>
    <?= $content ?>
</div>
