<div class="mb-6">
    <h1 class="page-title">Categories</h1>
    <p class="text-sm text-slate-500">Group your products. Add any new category (e.g. Watches) and its items can be sold in POS. The SKU prefix is used for automatic product codes.</p>
</div>

<div class="card overflow-x-auto">
    <table class="table">
        <thead>
        <tr><th>Name</th><th>SKU prefix</th><th>Track stock</th><th>Lens fields</th><th>Active</th><th>Products</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($categories as $c): $fid = 'cat-' . (int) $c['id']; ?>
            <tr>
                <td><input form="<?= $fid ?>" class="input !py-1.5" name="name" value="<?= e($c['name']) ?>" maxlength="100" required aria-label="Name"></td>
                <td><input form="<?= $fid ?>" class="input !w-24 !py-1.5 font-mono uppercase" name="sku_prefix" value="<?= e($c['sku_prefix']) ?>" maxlength="6" required aria-label="SKU prefix"></td>
                <td><input form="<?= $fid ?>" type="checkbox" name="track_stock" value="1" class="h-4 w-4 rounded border-slate-300" <?= $c['track_stock'] ? 'checked' : '' ?> aria-label="Track stock"></td>
                <td><input form="<?= $fid ?>" type="checkbox" name="is_lens" value="1" class="h-4 w-4 rounded border-slate-300" <?= $c['is_lens'] ? 'checked' : '' ?> aria-label="Lens fields"></td>
                <td><input form="<?= $fid ?>" type="checkbox" name="active" value="1" class="h-4 w-4 rounded border-slate-300" <?= $c['active'] ? 'checked' : '' ?> aria-label="Active"></td>
                <td><a class="text-brand-600 hover:underline" href="<?= url('/products', ['category' => (int) $c['id']]) ?>"><?= (int) $c['product_count'] ?></a></td>
                <td class="text-right">
                    <form id="<?= $fid ?>" method="post" action="<?= url('/categories/' . (int) $c['id']) ?>"><?= csrf_field() ?><button class="btn-light btn-sm">Save</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
        <tr class="bg-slate-50">
            <td class="px-4 py-3"><input form="cat-new" class="input !py-1.5" name="name" placeholder="New category, e.g. Watches" maxlength="100" required></td>
            <td class="px-4 py-3"><input form="cat-new" class="input !w-24 !py-1.5 font-mono uppercase" name="sku_prefix" placeholder="WCH" maxlength="6" required></td>
            <td class="px-4 py-3"><input form="cat-new" type="checkbox" name="track_stock" value="1" class="h-4 w-4 rounded border-slate-300" checked aria-label="Track stock"></td>
            <td class="px-4 py-3"><input form="cat-new" type="checkbox" name="is_lens" value="1" class="h-4 w-4 rounded border-slate-300" aria-label="Lens fields"></td>
            <td class="px-4 py-3" colspan="2"></td>
            <td class="px-4 py-3 text-right"><form id="cat-new" method="post" action="<?= url('/categories') ?>"><?= csrf_field() ?><button class="btn-primary btn-sm">Add</button></form></td>
        </tr>
        </tfoot>
    </table>
</div>
<p class="mt-3 text-xs text-slate-500"><b>Track stock</b>: new products in this category count stock (turn off for services). <b>Lens fields</b>: show lens type, material/index, coatings and power range on products.</p>
