<?php
/** Popup: add a debt that was owed to this supplier before the system started. Expects $s. */
use App\Core\Auth;
?>
<div class="mb-6" data-modal-head>
    <a href="<?= url('/suppliers/' . (int) $s['id']) ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; <?= e($s['name']) ?></a>
    <h1 class="page-title mt-1">Add old debt</h1>
    <p class="mt-1 text-sm text-slate-500" data-modal-sub><?= e($s['name']) ?> · money owed before this system</p>
</div>

<?php if (!Auth::branchId()): ?>
    <div class="max-w-md rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" data-modal-plain data-modal-size="sm">
        You are viewing all branches. Choose a branch in the top bar first.
    </div>
<?php else: ?>
<form method="post" action="<?= url('/suppliers/' . (int) $s['id'] . '/opening') ?>" class="card max-w-md" data-enter-next data-modal-plain data-modal-size="sm">
    <?= csrf_field() ?>
    <div class="card-body space-y-5">
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="od-amount">Amount *</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">$</span>
                    <input class="input pl-7 tabular-nums" id="od-amount" name="amount" type="number" min="0.01" step="0.01" required autofocus>
                </div>
            </div>
            <div>
                <label class="label" for="od-date">Date</label>
                <input class="input" id="od-date" name="date" type="date" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
            </div>
        </div>
        <div>
            <label class="label" for="od-notes">Note</label>
            <input class="input" id="od-notes" name="notes" maxlength="255" placeholder="e.g. balance from old ledger book">
        </div>
    </div>
    <div class="form-footer flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
        <button class="btn-primary order-last">Add old debt</button>
        <a href="<?= url('/suppliers/' . (int) $s['id']) ?>" class="btn-light">Back</a>
    </div>
</form>
<?php endif; ?>
