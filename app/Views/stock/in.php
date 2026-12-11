<?php
use App\Core\Auth;
use App\Models\Branch;
$branch = Branch::find((int) Auth::branchId());
?>
<script src="<?= asset('assets/js/product-picker.js') ?>"></script>
<div class="mx-auto max-w-5xl">
<div class="mb-6">
    <a href="<?= url('/products') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Products</a>
    <h1 class="page-title mt-1">Receive goods</h1>
    <p class="text-sm text-slate-500">Goods arriving at <b><?= e($branch['name']) ?></b>. Choose the supplier to record their invoice and what you owe them.</p>
</div>

<form method="post" action="<?= url('/stock/in') ?>" class="card"
      x-data='{ sup: "<?= (int) $supplierId ?: '' ?>", disc: 0, payAmt: "",
               sub() { return this.lines.reduce((s, l) => s + (+l.qty || 0) * (+l.cost || 0), 0); },
               total() { return Math.max(0, this.sub() - (+this.disc || 0)); },
               owe() { return Math.max(0, this.total() - (+this.payAmt || 0)); },
               lines: <?= e(json_encode($preselected ? [$preselected + ['qty' => 1, 'cost' => $preselected['cost_price']]] : [])) ?>,
               created(r) {
                   if (r.type === "product") { this.add(r); return; }
                   if (r.type === "supplier") {
                       const sel = document.getElementById("supplier_id");
                       if (![...sel.options].some(o => o.value == r.id)) sel.add(new Option(r.name, r.id));
                       this.$nextTick(() => { this.sup = String(r.id); sel.value = String(r.id); });
                   }
               },
               add(p) {
                   if (!p.track_stock) { alert(p.name + " is a service - stock is not tracked."); return; }
                   const found = this.lines.find(l => l.id === p.id);
                   if (found) { found.qty++; return; }
                   this.lines.push({ id: p.id, sku: p.sku, name: p.name, quantity: p.quantity, qty: 1, cost: p.cost_price ?? 0 });
                   this.$nextTick(() => { const q = document.querySelectorAll("[data-qty]"); q[q.length - 1]?.select(); });
               } }'
      @product-picked="add($event.detail)"
      @modal-created.window="created($event.detail)"
      data-confirm="Save and receive these items into stock?">
    <?= csrf_field() ?>
    <div class="card-body space-y-4">
        <div class="flex gap-2">
            <div class="flex-1"><?php $pickerCreate = true; include BASE_DIR . '/app/Views/partials/product_picker.php'; ?></div>
            <?php if (can('products.manage')): ?>
                <a href="<?= url('/products/create', ['pick' => 1]) ?>" data-modal data-modal-pick class="btn-light whitespace-nowrap" title="Create a product that is not in the list yet">+ New product</a>
            <?php endif; ?>
        </div>

        <div class="overflow-x-auto rounded-lg border border-slate-200">
            <table class="table">
                <thead><tr><th>Product</th><th class="text-right">Current</th><th class="w-32">Qty received</th><th class="w-36">Unit cost</th><th class="text-right">Line cost</th><th></th></tr></thead>
                <tbody>
                <template x-if="!lines.length">
                    <tr><td colspan="6" class="py-10 text-center text-slate-400">Search above and press Enter to add products, or click <b class="font-medium text-slate-600">+ New product</b> for one that is not in the list yet.</td></tr>
                </template>
                <template x-for="(l, i) in lines" :key="l.id">
                    <tr>
                        <td><span class="font-medium text-slate-800" x-text="l.name"></span>
                            <span class="block font-mono text-xs text-slate-400" x-text="l.sku"></span>
                            <input type="hidden" :name="`items[${i}][product_id]`" :value="l.id"></td>
                        <td class="text-right tabular-nums text-slate-500" x-text="l.quantity"></td>
                        <td><input class="input text-right" type="number" min="1" step="1" required data-qty :name="`items[${i}][qty]`" x-model.number="l.qty"
                                   @keydown.enter.prevent="document.getElementById('product-search').focus()"></td>
                        <td><div class="relative"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">$</span>
                            <input class="input pl-7 text-right" type="number" min="0" step="0.01" :name="`items[${i}][cost]`" x-model.number="l.cost"
                                   @keydown.enter.prevent="document.getElementById('product-search').focus()"></div></td>
                        <td class="text-right tabular-nums" x-text="'$' + ((+l.qty || 0) * (+l.cost || 0)).toFixed(2)"></td>
                        <td class="text-right"><button type="button" class="text-slate-400 hover:text-red-600" @click="lines.splice(i, 1)" aria-label="Remove">✕</button></td>
                    </tr>
                </template>
                </tbody>
                <tfoot x-show="lines.length">
                <tr class="bg-slate-50 font-medium">
                    <td colspan="2" class="px-4 py-2.5">Total</td>
                    <td class="px-4 py-2.5 text-right tabular-nums" x-text="lines.reduce((s, l) => s + (+l.qty || 0), 0) + ' units'"></td>
                    <td></td>
                    <td class="px-4 py-2.5 text-right tabular-nums" x-text="'$' + lines.reduce((s, l) => s + (+l.qty || 0) * (+l.cost || 0), 0).toFixed(2)"></td>
                    <td></td>
                </tr>
                </tfoot>
            </table>
        </div>

        <!-- Supplier invoice (purchase) -->
        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="sm:col-span-3">
                    <label class="label" for="supplier_id">Supplier</label>
                    <div class="flex gap-2">
                        <select class="input" id="supplier_id" name="supplier_id" x-model="sup">
                            <option value="">— No supplier (stock correction / internal) —</option>
                            <?php foreach ($suppliers as $id => $name): ?>
                                <option value="<?= (int) $id ?>"><?= e($name) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <a href="<?= url('/suppliers/create') ?>" data-modal data-modal-pick class="btn-light whitespace-nowrap" title="Add a supplier">+ New supplier</a>
                    </div>
                    <p class="hint" x-show="!sup">Without a supplier, stock is added but no invoice or debt is recorded.</p>
                </div>
                <template x-if="sup">
                    <div class="contents">
                        <div><label class="label" for="supplier_invoice_no">Their invoice no.</label>
                            <input class="input" id="supplier_invoice_no" name="supplier_invoice_no" maxlength="60" placeholder="e.g. INV-2045"></div>
                        <div><label class="label" for="invoice_date">Invoice date</label>
                            <input class="input" type="date" id="invoice_date" name="invoice_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
                        <div><label class="label" for="due_date">Pay by (due date)</label>
                            <input class="input" type="date" id="due_date" name="due_date" min="<?= date('Y-m-d') ?>"></div>
                        <div><label class="label" for="discount">Invoice discount ($)</label>
                            <input class="input text-right" type="number" min="0" step="0.01" id="discount" name="discount" x-model="disc"></div>
                        <div class="sm:col-span-2 rounded-lg bg-white p-3 ring-1 ring-slate-200">
                            <div class="flex justify-between text-sm"><span class="text-slate-500">Invoice total</span><b class="tabular-nums" x-text="'$' + total().toFixed(2)"></b></div>
                            <div class="mt-2 grid grid-cols-3 gap-2">
                                <select class="input !py-1.5" name="pay_method_id" aria-label="Paid with">
                                    <?php foreach ($methods as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?>
                                </select>
                                <input class="input !py-1.5 text-right" type="number" min="0" step="0.01" name="pay_amount" x-model="payAmt" placeholder="Paid now $" aria-label="Paid now">
                                <input class="input !py-1.5" name="pay_reference" maxlength="100" placeholder="Reference">
                            </div>
                            <div class="mt-2 flex justify-between text-sm"><span class="text-slate-500">We will owe</span>
                                <b class="tabular-nums" :class="owe() > 0 ? 'text-red-600' : 'text-emerald-600'" x-text="'$' + owe().toFixed(2)"></b></div>
                            <button type="button" class="mt-1 text-xs font-medium text-slate-600 hover:text-slate-900 hover:underline" @click="payAmt = total().toFixed(2)">Paid in full</button>
                        </div>
                    </div>
                </template>
                <div class="sm:col-span-3"><label class="label" for="reference">Notes</label>
                    <input class="input" id="reference" name="reference" maxlength="200" placeholder="e.g. Dubai shipment, carton 3 of 5"></div>
                <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-3">
                    <input type="checkbox" name="update_cost" value="1" class="h-4 w-4 rounded border-slate-300">
                    Update each product's cost price to the unit cost entered
                </label>
            </div>
        </div>
    </div>
    <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
        <a href="<?= url('/products') ?>" class="btn-light">Cancel</a>
        <button class="btn-primary" :disabled="!lines.length" x-text="sup ? 'Save purchase invoice & receive stock' : 'Receive stock'">Receive stock</button>
    </div>
</form>
</div>
