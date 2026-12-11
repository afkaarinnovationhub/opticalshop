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
    /* A single form (data-modal-plain): no card-in-card, buttons pinned to the bottom edge. */
    [data-modal-fragment] [data-modal-plain] { border: 0; box-shadow: none; border-radius: 0; background: transparent; }
    [data-modal-fragment] [data-modal-plain] > .card-body { padding: 0; }
    [data-modal-fragment] [data-modal-plain] > .form-footer {
        position: sticky; bottom: -1.5rem; z-index: 1;
        margin: 1.75rem -1.5rem -1.5rem; padding: 1rem 1.5rem;
        background: #fff; border-top: 1px solid #e6e6e6;
    }
</style>
<div data-modal-fragment data-title="<?= e($title ?? '') ?>">
    <?php include BASE_DIR . '/app/Views/partials/flash.php'; ?>
    <?= $content ?>
</div>
