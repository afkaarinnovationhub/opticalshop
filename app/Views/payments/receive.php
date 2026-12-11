<?php
/** Popup to collect money on one open invoice. Expects $s (sale row) and $methods. */
$balance = (float) $s['balance'];
?>
<div class="mb-6" data-modal-head>
    <a href="<?= url('/payments') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Receive balance</a>
    <h1 class="page-title mt-1">Receive payment</h1>
    <p class="mt-1 text-sm text-slate-500" data-modal-sub><?= e($s['customer_name'] ?? 'Walk-in') ?> · <?= e($s['invoice_no']) ?></p>
</div>

<form method="post" action="<?= url('/payments/' . (int) $s['id']) ?>" class="card max-w-md" data-enter-next
      data-modal-plain data-modal-size="sm" x-data="{ amount: '<?= e(number_format($balance, 2, '.', '')) ?>' }">
    <?= csrf_field() ?>
    <div class="card-body space-y-5">
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="truncate font-medium text-slate-900"><?= e($s['customer_name'] ?? 'Walk-in') ?></div>
                    <div class="text-xs text-slate-500"><?= e($s['customer_code'] ?? '') ?><?= $s['customer_phone'] ? ' · ' . e($s['customer_phone']) : '' ?></div>
                </div>
                <span class="<?= e(App\Models\Sale::BADGES[$s['status']] ?? 'badge-gray') ?>"><?= e(App\Models\Sale::STATUSES[$s['status']] ?? $s['status']) ?></span>
            </div>
            <dl class="mt-4 grid grid-cols-3 gap-3 border-t border-slate-200 pt-3 text-sm">
                <div><dt class="text-xs text-slate-500">Total</dt><dd class="tabular-nums text-slate-800"><?= money($s['total']) ?></dd></div>
                <div><dt class="text-xs text-slate-500">Paid</dt><dd class="tabular-nums text-slate-800"><?= money($s['paid']) ?></dd></div>
                <div class="text-right"><dt class="text-xs text-slate-500">Balance due</dt><dd class="font-semibold tabular-nums text-red-600"><?= money($balance) ?></dd></div>
            </dl>
        </div>

        <div>
            <div class="mb-1 flex items-center justify-between">
                <label class="label !mb-0" for="pay-amount">Amount *</label>
                <button type="button" class="text-xs font-medium text-slate-500 hover:text-slate-900"
                        @click="amount = '<?= e(number_format($balance, 2, '.', '')) ?>'; $refs.amt.focus()">Full balance</button>
            </div>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">$</span>
                <input class="input pl-7 text-lg font-semibold tabular-nums" id="pay-amount" x-ref="amt" x-model="amount" type="number" name="amount"
                       min="0.01" max="<?= e($s['balance']) ?>" step="0.01" required autofocus>
            </div>
            <p class="hint" x-show="Number(amount) > 0 && Number(amount) < <?= $balance ?>" x-cloak>
                Balance left after this payment: <b class="tabular-nums" x-text="'$' + (<?= $balance ?> - Number(amount)).toFixed(2)"></b>
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="pay-method">Method *</label>
                <select class="input" id="pay-method" name="method_id" required>
                    <?php foreach ($methods as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="label" for="pay-ref">Reference</label>
                <input class="input" id="pay-ref" name="reference" maxlength="100" placeholder="EVC / bank ref">
            </div>
        </div>
    </div>

    <div class="form-footer flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
        <button class="btn-primary order-last">
            Receive <span class="tabular-nums" x-text="Number(amount) > 0 ? '$' + Number(amount).toFixed(2) : ''"></span>
        </button>
        <a href="<?= url('/payments') ?>" class="btn-light" data-modal-close>Cancel</a>
    </div>
</form>
