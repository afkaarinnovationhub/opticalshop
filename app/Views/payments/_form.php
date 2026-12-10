<?php /** Payment form for one open sale. Expects $s (sale row) and $methods. */ ?>
<form method="post" action="<?= url('/payments/' . (int) $s['id']) ?>" class="flex flex-wrap items-end gap-2" data-enter-next
      data-confirm="Receive this payment for <?= e($s['invoice_no']) ?>?">
    <?= csrf_field() ?>
    <?php if (!empty($returnTo)): ?><input type="hidden" name="return_to" value="<?= e($returnTo) ?>"><?php endif; ?>
    <div>
        <label class="label text-xs">Amount</label>
        <div class="relative"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">$</span>
            <input class="input !w-32 pl-7 text-right" type="number" name="amount" min="0.01" max="<?= e($s['balance']) ?>" step="0.01" value="<?= e($s['balance']) ?>" required></div>
    </div>
    <div>
        <label class="label text-xs">Method</label>
        <select class="input" name="method_id" required>
            <?php foreach ($methods as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="min-w-[10rem] flex-1">
        <label class="label text-xs">Reference</label>
        <input class="input" name="reference" maxlength="100" placeholder="optional">
    </div>
    <button class="btn-primary">Receive</button>
</form>
