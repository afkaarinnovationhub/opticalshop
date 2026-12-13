<?php
/**
 * Popup: cancel (void) a purchase invoice or a supplier payment, with a reason.
 * Expects $kind ('invoice'|'payment'), $number, $amount, $action, $back, $note.
 */
?>
<div class="mb-6" data-modal-head>
    <a href="<?= e($back) ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Back</a>
    <h1 class="page-title mt-1"><?= $kind === 'invoice' ? 'Void purchase invoice' : 'Void payment' ?></h1>
    <p class="mt-1 text-sm text-slate-500" data-modal-sub><?= e($number) ?> · <?= money($amount) ?></p>
</div>

<form method="post" action="<?= e($action) ?>" class="card max-w-md" data-modal-plain data-modal-size="sm">
    <?= csrf_field() ?>
    <div class="card-body space-y-4">
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"><?= e($note) ?></div>
        <div>
            <label class="label" for="void-reason">Reason *</label>
            <input class="input" id="void-reason" name="reason" required minlength="3" maxlength="255" autofocus placeholder="e.g. entered twice, wrong amount">
        </div>
    </div>
    <div class="form-footer flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
        <button class="btn-danger order-last"><?= $kind === 'invoice' ? 'Void invoice' : 'Void payment' ?></button>
        <a href="<?= e($back) ?>" class="btn-light">Back</a>
    </div>
</form>
