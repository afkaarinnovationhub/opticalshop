<?php /** Product search box. Emits Alpine event "product-picked" with the product. $pickerPlaceholder optional;
       $pickerCreate = true offers "+ Create product" (popup) when nothing matches. */ ?>
<div class="relative" x-data="productPicker('<?= url('/products/search') ?>')" @click.outside="open = false">
    <input type="text" class="input" x-model="q" @input="search()" autocomplete="off"
           @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
           @keydown.enter.prevent.stop="choose()" @keydown.escape="open = false"
           placeholder="<?= e($pickerPlaceholder ?? 'Search product by name, SKU, brand… then press Enter') ?>" id="product-search">
    <div x-show="open" x-cloak class="absolute z-30 mt-1 max-h-80 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-lg">
        <template x-if="!results.length"><div class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
            <span class="text-slate-400">No matching products.</span>
            <?php if (!empty($pickerCreate) && can('products.manage')): ?>
                <a class="font-medium text-slate-900 hover:underline" data-modal data-modal-pick
                   :href="'<?= url('/products/create') ?>?pick=1&name=' + encodeURIComponent(q.trim())" @click="open = false">+ Create “<span x-text="q.trim()"></span>”</a>
            <?php endif; ?>
        </div></template>
        <template x-for="(p, i) in results" :key="p.id">
            <button type="button" class="flex w-full items-center justify-between gap-4 px-4 py-2 text-left text-sm"
                    :class="i === active ? 'bg-slate-100' : 'hover:bg-slate-50'" @mouseenter="active = i" @click="choose(i)">
                <span>
                    <span class="font-medium text-slate-800" x-text="p.name"></span>
                    <span class="block text-xs text-slate-400"><span class="font-mono" x-text="p.sku"></span> · <span x-text="p.detail"></span></span>
                </span>
                <span class="whitespace-nowrap text-right text-xs">
                    <span class="block font-medium text-slate-700" x-text="'$' + p.sale_price.toFixed(2)"></span>
                    <span x-show="p.track_stock" :class="p.quantity > 0 ? 'text-slate-500' : 'text-red-600'" x-text="'Stock: ' + p.quantity"></span>
                    <span x-show="!p.track_stock" class="text-slate-400">Service</span>
                </span>
            </button>
        </template>
    </div>
</div>
