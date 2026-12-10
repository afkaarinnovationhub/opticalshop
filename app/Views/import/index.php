<?php use App\Services\CsvImporter; ?>
<div class="mb-6">
    <h1 class="page-title">Import data from Excel / CSV</h1>
    <p class="text-sm text-slate-500">Upload → match columns → check the preview → confirm. Nothing is saved until you confirm.</p>
</div>

<?php if ($pending): ?>
    <div class="mb-4 flex max-w-3xl flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <span>You have an unfinished import: <b><?= e($pending['original']) ?></b> (<?= (int) $pending['rows'] ?> rows).</span>
        <span class="flex gap-2">
            <a class="btn-light btn-sm" href="<?= url('/import/map') ?>">Continue</a>
            <form method="post" action="<?= url('/import/cancel') ?>"><?= csrf_field() ?><button class="btn-light btn-sm">Discard</button></form>
        </span>
    </div>
<?php endif; ?>

<div class="grid max-w-5xl gap-6 lg:grid-cols-5">
    <form method="post" action="<?= url('/import/upload') ?>" enctype="multipart/form-data" class="card lg:col-span-3">
        <?= csrf_field() ?>
        <div class="card-body space-y-5">
            <div>
                <span class="label">What are you importing?</span>
                <div class="grid gap-2 sm:grid-cols-2">
                    <?php foreach (CsvImporter::TYPES as $k => $label): ?>
                        <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 px-4 py-3 text-sm hover:bg-slate-50 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                            <input type="radio" name="type" value="<?= $k ?>" required <?= $k === 'customers' ? 'checked' : '' ?>> <?= e($label) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <label class="label" for="file">CSV file</label>
                <input type="file" id="file" name="file" accept=".csv,text/csv" required class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:text-slate-700">
                <p class="hint">Max 5 MB, <?= CsvImporter::MAX_ROWS ?> rows. Opening stock is added to the branch selected in the top bar.</p>
            </div>
        </div>
        <div class="flex justify-end border-t border-slate-200 px-5 py-4">
            <button class="btn-primary">Upload &amp; continue</button>
        </div>
    </form>

    <div class="card card-body h-fit text-sm lg:col-span-2">
        <h2 class="font-semibold text-slate-800">Templates</h2>
        <p class="mt-1 text-slate-500">Download, fill in Excel, then <b>File → Save As → CSV UTF-8</b>. Your own column names also work — you match them in the next step.</p>
        <div class="mt-3 flex flex-col gap-2">
            <a class="btn-light justify-start" href="<?= url('/import/template/customers.csv') ?>">⬇ Customers template</a>
            <a class="btn-light justify-start" href="<?= url('/import/template/products.csv') ?>">⬇ Products template</a>
        </div>
        <ul class="mt-4 list-disc space-y-1 pl-5 text-xs text-slate-500">
            <li>Product <b>category</b> must match an existing category name.</li>
            <li>Leave <b>SKU</b> empty to generate codes automatically.</li>
            <li>Dates: <b>YYYY-MM-DD</b> or <b>DD/MM/YYYY</b>. Gender: male / female.</li>
        </ul>
    </div>
</div>
