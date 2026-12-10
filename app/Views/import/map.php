<div class="mb-6">
    <a href="<?= url('/import') ?>" class="back-link text-sm text-slate-500 hover:text-slate-700">&larr; Import</a>
    <h1 class="page-title mt-1">Step 2 · Match columns</h1>
    <p class="text-sm text-slate-500"><b><?= e($imp['original']) ?></b> · <?= (int) $imp['rows'] ?> rows · importing <?= e($imp['type']) ?>. We guessed the matches — check them.</p>
</div>

<form method="post" action="<?= url('/import/map') ?>" class="card max-w-5xl">
    <?= csrf_field() ?>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Field in system</th><th>Column in your file</th><th>Example values</th></tr></thead>
            <tbody>
            <?php foreach ($fields as $key => [$label, $required]): $sel = $imp['mapping'][$key] ?? null; ?>
                <tr>
                    <td class="font-medium text-slate-800"><?= e($label) ?><?= $required ? ' <span class="text-red-500">*</span>' : '' ?></td>
                    <td>
                        <select class="input !py-1.5 <?= $required && $sel === null ? 'input-error' : '' ?>" name="map[<?= e($key) ?>]">
                            <option value="">— not in file —</option>
                            <?php foreach ($headers as $i => $h): ?>
                                <option value="<?= (int) $i ?>" <?= $sel === $i ? 'selected' : '' ?>><?= e($h !== '' ? $h : 'Column ' . ($i + 1)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="max-w-xs truncate text-xs text-slate-500">
                        <?= $sel !== null ? e(implode(' · ', array_filter(array_map(fn ($r) => $r[$sel] ?? '', $sample), 'strlen'))) : '' ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($imp['type'] === 'customers'): ?>
        <label class="flex items-center gap-2 border-t border-slate-200 px-5 py-3 text-sm text-slate-700">
            <input type="checkbox" name="allow_duplicates" value="1" class="h-4 w-4 rounded border-slate-300" <?= !empty($imp['options']['allow_duplicates']) ? 'checked' : '' ?>>
            Allow phone numbers that are already registered (e.g. family members sharing a phone)
        </label>
    <?php endif; ?>
    <div class="flex justify-between gap-2 border-t border-slate-200 px-5 py-4">
        <button form="cancel-import" class="btn-light">Cancel import</button>
        <button class="btn-primary">Check &amp; preview &rarr;</button>
    </div>
</form>
<form id="cancel-import" method="post" action="<?= url('/import/cancel') ?>"><?= csrf_field() ?></form>
