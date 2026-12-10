<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Models\Branch;

$branch = Branch::find((int) Auth::branchId());
$cfg = [
    'cart'     => $cart,
    'methods'  => array_map(fn ($m) => ['id' => (int) $m['id'], 'name' => $m['name']], $methods),
    'customer' => $customer,
    'examId'   => $examId ? (string) $examId : '',
    'restore'  => $restore,
    'defaultPromised' => date('Y-m-d', strtotime('+2 days')),
    'csrf'     => Csrf::token(),
    'urls'     => [
        'customerSearch' => url('/customers/search.json'),
        'customerInfo'   => url('/pos/customer/__ID__'),
        'customerQuick'  => url('/customers/quick'),
        'products'       => url('/pos/products'),
    ],
];
?>
<script src="<?= asset('assets/js/pos.js') ?>"></script>

<div x-data='pos(<?= e(json_encode($cfg)) ?>)'>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Point of sale</h1>
        <p class="text-sm text-slate-500"><?= e($branch['name']) ?> · <span class="text-xs">F2 product · F4 customer · F8 pay full · F9 complete</span></p>
    </div>
    <a href="<?= url('/payments') ?>" class="btn-light">Receive balance</a>
</div>

<div class="grid gap-5 xl:grid-cols-5">
    <!-- Products: search + category buttons + clickable cards -->
    <div class="space-y-4 xl:col-span-3">
        <div class="card card-body space-y-3">
            <div class="relative">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                <input type="text" id="product-search" class="input !py-2.5 pl-10" placeholder="Search name, SKU, brand… Enter adds the first match (F2)" autocomplete="off"
                       x-model="q" @input="loadProducts(200)" @keydown.enter.prevent="addFirst()" @keydown.escape="q = ''; loadProducts()">
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="setCat('')" class="rounded-full px-3.5 py-1.5 text-sm font-medium transition"
                        :class="cat === '' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'">All</button>
                <?php foreach ($categories as $c): ?>
                    <button type="button" @click="setCat('<?= (int) $c['id'] ?>')" class="rounded-full px-3.5 py-1.5 text-sm font-medium transition"
                            :class="cat === '<?= (int) $c['id'] ?>' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"><?= e($c['name']) ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="relative min-h-[12rem]" :class="pLoading ? 'opacity-60' : ''">
            <template x-if="!products.length && !pLoading">
                <div class="card card-body py-12 text-center text-sm text-slate-400">No products found.</div>
            </template>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 2xl:grid-cols-4">
                <template x-for="p in products" :key="p.id">
                    <button type="button" @click="pick(p)" :disabled="soldOut(p)"
                            class="group relative flex min-h-[8.5rem] flex-col rounded-xl border bg-white p-3 text-left shadow-sm transition focus:outline-none focus:ring-2 focus:ring-brand-500"
                            :class="soldOut(p) ? 'cursor-not-allowed border-slate-200 opacity-50' : (inCart(p) ? 'border-brand-500 ring-1 ring-brand-500' : 'border-slate-200 hover:-translate-y-0.5 hover:border-brand-400 hover:shadow')">
                        <span x-show="inCart(p)" class="absolute -right-2 -top-2 flex h-6 min-w-[1.5rem] items-center justify-center rounded-full bg-brand-600 px-1.5 text-xs font-bold text-white" x-text="inCart(p)"></span>
                        <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400" x-text="p.category"></span>
                        <span class="mt-0.5 line-clamp-2 text-sm font-semibold leading-snug text-slate-800" x-text="p.name"></span>
                        <span class="mt-0.5 line-clamp-1 text-xs text-slate-500" x-text="p.lens || p.detail"></span>
                        <span class="mt-auto flex items-end justify-between gap-2 pt-2">
                            <span class="text-base font-bold tabular-nums text-slate-900" x-text="fmt(Math.round(p.sale_price * 100))"></span>
                            <template x-if="p.track_stock">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-medium"
                                      :class="left(p) <= 0 ? 'bg-red-100 text-red-700' : (left(p) <= 3 ? 'bg-amber-100 text-amber-700' : 'bg-emerald-50 text-emerald-700')"
                                      x-text="left(p) <= 0 ? 'Out of stock' : left(p) + ' left'"></span>
                            </template>
                            <template x-if="!p.track_stock"><span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-500">Service</span></template>
                        </span>
                    </button>
                </template>
            </div>
        </div>
    </div>

    <!-- Side panel -->
    <div class="space-y-4 xl:col-span-2">
        <!-- Customer -->
        <div class="card card-body">
            <div class="mb-2 flex items-center justify-between">
                <span class="text-sm font-semibold text-slate-800">Customer</span>
                <button type="button" x-show="customer" class="text-xs text-brand-600 hover:underline" @click="clearCustomer(true)">Change</button>
            </div>
            <template x-if="customer">
                <div>
                    <div class="font-medium text-slate-800" x-text="customer.name"></div>
                    <div class="text-xs text-slate-500"><span x-text="customer.code"></span> · <span x-text="customer.phone"></span></div>
                    <div x-show="customerBalance > 0" class="mt-2 rounded bg-red-50 px-2 py-1 text-xs text-red-700">Already owes <b x-text="fmt(Math.round(customerBalance * 100))"></b> on earlier invoices.</div>
                    <template x-if="exams.length">
                        <div class="mt-3">
                            <label class="label">Prescription</label>
                            <select class="input" x-model="examId">
                                <option value="">— none —</option>
                                <template x-for="ex in exams" :key="ex.id">
                                    <option :value="String(ex.id)" x-text="ex.date + ' · ' + ex.summary" :selected="String(ex.id) === String(examId)"></option>
                                </template>
                            </select>
                            <label x-show="selectedExam && selectedExam.fee_due" class="mt-2 flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" x-model="examFee" class="h-4 w-4 rounded border-slate-300">
                                Charge exam fee <b x-text="selectedExam ? fmt(Math.round(selectedExam.fee_amount * 100)) : ''"></b>
                            </label>
                            <div x-show="examId" class="mt-3 rounded-lg border border-violet-200 bg-violet-50/60 p-3">
                                <label class="flex items-center gap-2 text-sm font-medium text-violet-900">
                                    <input type="checkbox" x-model="job.create" class="h-4 w-4 rounded border-slate-300"> Create job order (glasses to make)
                                </label>
                                <div x-show="job.create" class="mt-2 space-y-2">
                                    <label class="block text-xs text-slate-600">Promised date
                                        <input type="date" class="input mt-1 !py-1.5" x-model="job.promised_date" min="<?= date('Y-m-d') ?>"></label>
                                    <input class="input !py-1.5 text-sm" placeholder="Workshop notes (fitting height, frame type…)" x-model="job.notes" maxlength="500">
                                    <p class="text-xs text-violet-700">Frame and lens items in the cart go on the job card.</p>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
            <template x-if="!customer && !adding">
                <div class="relative" @click.outside="cOpen = false">
                    <input x-ref="cust" class="input" placeholder="Walk-in · or search phone / name (F4)" x-model="cq" @input="searchCustomer()"
                           @keydown.arrow-down.prevent="cActive = Math.min(cActive + 1, cResults.length)" @keydown.arrow-up.prevent="cActive = Math.max(cActive - 1, 0)"
                           @keydown.enter.prevent="pickCustomer()" @keydown.escape="cOpen = false">
                    <div x-show="cOpen" class="absolute z-30 mt-1 w-full rounded-lg border border-slate-200 bg-white shadow-lg">
                        <template x-for="(c, i) in cResults" :key="c.id">
                            <button type="button" class="block w-full px-3 py-2 text-left text-sm" :class="i === cActive ? 'bg-brand-50' : 'hover:bg-slate-50'" @click="pickCustomer(i)" @mouseenter="cActive = i">
                                <span class="font-medium" x-text="c.name"></span> <span class="text-xs text-slate-500" x-text="c.phone + ' · ' + c.code"></span>
                            </button>
                        </template>
                        <button type="button" class="block w-full border-t border-slate-100 px-3 py-2 text-left text-sm text-brand-700" :class="cActive === cResults.length ? 'bg-brand-50' : 'hover:bg-slate-50'" @click="startAdd()">+ Register new customer</button>
                    </div>
                    <p class="hint">Leave empty for a walk-in customer (must pay in full).</p>
                </div>
            </template>
            <template x-if="!customer && adding">
                <div class="space-y-2">
                    <input x-ref="newName" class="input" placeholder="Full name" x-model="newName" @keydown.enter.prevent="$refs.newPhone.focus()">
                    <input x-ref="newPhone" class="input" placeholder="Phone" x-model="newPhone" @keydown.enter.prevent="quickAdd(false)">
                    <p x-show="addError" class="field-error" x-text="addError"></p>
                    <template x-if="dupes.length">
                        <div class="rounded border border-amber-200 bg-amber-50 p-2 text-xs text-amber-900">
                            Phone already registered:
                            <template x-for="d in dupes" :key="d.id">
                                <button type="button" class="mt-1 block text-left text-brand-700 hover:underline" @click="loadCustomer(d.id)" x-text="'Use ' + d.name + ' (' + d.code + ')'"></button>
                            </template>
                            <button type="button" class="mt-1 block text-left font-medium hover:underline" @click="quickAdd(true)">Register new anyway</button>
                        </div>
                    </template>
                    <div class="flex gap-2">
                        <button type="button" class="btn-primary btn-sm" @click="quickAdd(false)">Save customer</button>
                        <button type="button" class="btn-light btn-sm" @click="adding = false">Cancel</button>
                    </div>
                </div>
            </template>
        </div>

        <!-- Cart -->
        <div class="card">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                <span class="text-sm font-semibold text-slate-800">Cart <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600" x-text="cart.reduce((s, l) => s + (parseInt(l.qty) || 0), 0)"></span></span>
                <button type="button" x-show="cart.length" class="text-xs text-slate-500 hover:text-red-600" @click="if (confirm('Empty the cart?')) cart = []">Clear</button>
            </div>
            <template x-if="!cart.length && !feeC">
                <p class="px-4 py-8 text-center text-sm text-slate-400">Click a product to add it.</p>
            </template>
            <ul class="max-h-[22rem] divide-y divide-slate-100 overflow-y-auto">
                <template x-for="(l, i) in cart" :key="l.id">
                    <li class="px-4 py-2.5" x-data="{ disc: +l.discount > 0 }">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-slate-800" x-text="l.name"></div>
                                <div class="text-xs text-slate-400"><span x-text="fmt(Math.round(l.price * 100))"></span> each
                                    <template x-if="l.track && l.qty > l.stock"><span class="font-semibold text-red-600" x-text="' · only ' + l.stock + ' in stock'"></span></template></div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm font-semibold tabular-nums" x-text="fmt(lineC(l))"></div>
                                <button type="button" class="text-xs text-slate-400 hover:text-red-600" @click="cart.splice(i, 1)">Remove</button>
                            </div>
                        </div>
                        <div class="mt-1.5 flex items-center gap-2">
                            <div class="flex items-center rounded-lg border border-slate-300">
                                <button type="button" class="px-2.5 py-1 text-slate-600 hover:bg-slate-100" @click="inc(l, -1)" aria-label="Less">−</button>
                                <input type="number" min="1" step="1" class="w-12 border-x border-slate-300 py-1 text-center text-sm focus:outline-none" x-model.number="l.qty">
                                <button type="button" class="px-2.5 py-1 text-slate-600 hover:bg-slate-100" @click="inc(l, 1)" aria-label="More">+</button>
                            </div>
                            <button type="button" x-show="!disc" class="text-xs text-brand-600 hover:underline" @click="disc = true">+ Discount</button>
                            <label x-show="disc" class="flex items-center gap-1 text-xs text-slate-500">Discount $
                                <input type="number" min="0" step="0.01" class="w-20 rounded-md border border-slate-300 px-2 py-1 text-right text-sm" x-model="l.discount"></label>
                        </div>
                    </li>
                </template>
                <template x-if="feeC">
                    <li class="flex items-center justify-between bg-amber-50/70 px-4 py-2.5">
                        <div><div class="text-sm font-medium text-slate-800">Eye exam fee</div><div class="text-xs text-slate-400" x-text="selectedExam ? 'Exam ' + selectedExam.date : ''"></div></div>
                        <div class="text-right"><div class="text-sm font-semibold tabular-nums" x-text="fmt(feeC)"></div>
                            <button type="button" class="text-xs text-slate-400 hover:text-red-600" @click="examFee = false">Remove</button></div>
                    </li>
                </template>
            </ul>
        </div>

        <!-- Totals & payment -->
        <div class="card card-body space-y-3">
            <div class="flex justify-between text-sm"><span class="text-slate-500">Subtotal</span><span class="tabular-nums" x-text="fmt(subtotalC)"></span></div>
            <div class="flex items-center justify-between gap-3 text-sm">
                <span class="text-slate-500">Invoice discount $</span>
                <input type="number" min="0" step="0.01" class="input !w-28 !py-1 text-right" x-model="discount">
            </div>
            <div class="flex justify-between border-t border-slate-200 pt-3 text-lg font-semibold"><span>Total</span><span class="tabular-nums" x-text="fmt(totalC)"></span></div>

            <div class="space-y-2 border-t border-slate-200 pt-3">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold text-slate-800">Payment</span>
                    <button type="button" class="text-xs text-brand-600 hover:underline" @click="payFull()">Pay full (F8)</button>
                </div>
                <template x-for="(p, i) in payments" :key="i">
                    <div class="space-y-1 rounded-lg bg-slate-50 p-2">
                        <div class="flex gap-2">
                            <select class="input !py-1.5" x-model.number="p.method_id">
                                <template x-for="m in methods" :key="m.id"><option :value="m.id" x-text="m.name" :selected="m.id == p.method_id"></option></template>
                            </select>
                            <input type="number" min="0" step="0.01" class="input !w-32 !py-1.5 text-right" placeholder="0.00" x-model="p.amount">
                            <button type="button" x-show="i > 0" class="px-1 text-slate-400 hover:text-red-600" @click="payments.splice(i, 1)" aria-label="Remove">✕</button>
                        </div>
                        <input class="input !py-1 text-xs" placeholder="Reference (EVC / eDahab / bank ref) — optional" x-model="p.reference" x-show="p.method_id != methods[0].id">
                    </div>
                </template>
                <button type="button" class="text-xs text-brand-600 hover:underline" @click="addPayment()">+ Split payment (another method)</button>
            </div>

            <div class="space-y-1 border-t border-slate-200 pt-3">
                <div class="flex justify-between text-sm"><span class="text-slate-500">Paid (advance)</span><span class="tabular-nums" x-text="fmt(paidC)"></span></div>
                <div class="flex justify-between text-lg font-semibold" :class="balanceC > 0 ? 'text-red-600' : (balanceC < 0 ? 'text-amber-600' : 'text-emerald-600')">
                    <span x-text="balanceC < 0 ? 'Overpaid' : 'Balance'"></span><span class="tabular-nums" x-text="fmt(Math.abs(balanceC))"></span>
                </div>
            </div>

            <textarea class="input text-sm" rows="1" placeholder="Notes (optional)" x-model="notes" maxlength="500"></textarea>

            <form method="post" action="<?= url('/pos') ?>" x-ref="form">
                <?= csrf_field() ?>
                <input type="hidden" name="payload" x-ref="payload">
                <button type="button" class="btn-primary w-full py-3 text-base" @click="submit()" :disabled="submitting || (!cart.length && !feeC)">
                    <span x-text="submitting ? 'Saving…' : 'Complete sale (F9)'"></span>
                </button>
            </form>
        </div>
    </div>
</div>
</div>
