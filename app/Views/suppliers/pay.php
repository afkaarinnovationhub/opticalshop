<?php
/** Popup to pay a supplier (oldest open invoices are paid first). Expects $s (supplier with owed), $methods. */
use App\Core\Auth;

$owed = (float) $s['owed'];
?>
<div class="mb-6" data-modal-head>
    <a href="<?= url('/suppliers') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Suppliers</a>
    <h1 class="page-title mt-1">Pay supplier</h1>
    <p class="mt-1 text-sm text-slate-500" data-modal-sub><?= e($s['name']) ?></p>
</div>

<?php if ($owed <= 0): ?>
    <div class="max-w-md py-6 text-center text-sm text-slate-500" data-modal-plain data-modal-size="sm">Nothing is owed to this supplier.</div>
<?php elseif (!Auth::branchId()): ?>
    <div class="max-w-md rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" data-modal-plain data-modal-size="sm">
        You are viewing all branches. Choose a branch in the top bar to record a payment.
    </div>
<?php else: ?>
<form method="post" action="<?= url('/suppliers/' . (int) $s['id'] . '/pay') ?>" class="card max-w-md" data-enter-next
      data-modal-plain data-modal-size="sm" x-data="{ amount: '<?= e(number_format($owed, 2, '.', '')) ?>' }">
    <?= csrf_field() ?>
    <div class="card-body space-y-5">
        <div>
            <div class="mb-1 flex items-center justify-between">
                <label class="label !mb-0" for="sp-amount">Amount *</label>
                <button type="button" class="text-xs font-medium text-slate-500 hover:text-slate-900"
                        @click="amount = '<?= e(number_format($owed, 2, '.', '')) ?>'; $refs.amt.focus()">Pay all</button>
            </div>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">$</span>
                <input class="input pl-7 text-lg font-semibold tabular-nums" id="sp-amount" x-ref="amt" x-model="amount" type="number" name="amount"
                       min="0.01" max="<?= e($s['owed']) ?>" step="0.01" required autofocus>
            </div>
            <p class="hint" x-show="Number(amount) > 0 && Number(amount) < <?= $owed ?>" x-cloak>
                Still owed after this payment: <b class="tabular-nums" x-text="'$' + (<?= $owed ?> - Number(amount)).toFixed(2)"></b>
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="sp-method">Paid with *</label>
                <select class="input" id="sp-method" name="method_id" required>
                    <?php foreach ($methods as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="label" for="sp-ref">Reference</label>
                <input class="input" id="sp-ref" name="reference" maxlength="100" placeholder="EVC / bank ref">
            </div>
        </div>
        <div>
            <label class="label" for="sp-notes">Note</label>
            <input class="input" id="sp-notes" name="notes" maxlength="255" placeholder="optional">
        </div>

    </div>

    <div class="form-footer flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
        <button class="btn-primary order-last">
            Pay <span class="tabular-nums" x-text="Number(amount) > 0 ? '$' + Number(amount).toFixed(2) : ''"></span>
        </button>
        <a href="<?= url('/suppliers') ?>" class="btn-light" data-modal-close>Cancel</a>
    </div>
</form>
<?php endif; ?>
