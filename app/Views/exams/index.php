<?php use App\Services\Prescription as Rx; ?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Eye exams</h1>
        <p class="text-sm text-slate-500"><?= $f['from'] === date('Y-m-d') && $f['to'] === date('Y-m-d') ? "Today's exams" : 'Exams in the selected period' ?><?= App\Core\Auth::branchId() ? '' : ' · all branches' ?></p>
    </div>
    <?php if (can('exams.manage')): ?>
        <a href="<?= url('/exams/create') ?>" data-modal class="btn-primary">+ New eye exam</a>
    <?php endif; ?>
</div>

<form method="get" action="<?= url('/exams') ?>" class="card card-body mb-4 flex flex-wrap items-end gap-3">
    <div class="min-w-[12rem] flex-1">
        <label class="label" for="q">Customer</label>
        <input class="input" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Name, phone or code">
    </div>
    <div>
        <label class="label" for="from">From</label>
        <input class="input" type="date" id="from" name="from" value="<?= e($f['from']) ?>">
    </div>
    <div>
        <label class="label" for="to">To</label>
        <input class="input" type="date" id="to" name="to" value="<?= e($f['to']) ?>">
    </div>
    <div>
        <label class="label" for="doctor">Doctor</label>
        <select class="input" id="doctor" name="doctor">
            <option value="">All</option>
            <?php foreach ($doctors as $id => $name): ?>
                <option value="<?= (int) $id ?>" <?= (string) $f['doctor'] === (string) $id ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn-light">Filter</button>
    <a class="btn-light" href="<?= url('/exams', ['from' => date('Y-m-d', strtotime('-30 days')), 'to' => date('Y-m-d')]) ?>">Last 30 days</a>
</form>

<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>Date</th><th>Customer</th><th>Prescription</th><th>Doctor</th><th>Fee</th><th></th></tr></thead>
        <tbody>
        <?php if (!$exams): ?>
            <tr><td colspan="6" class="py-10 text-center text-slate-400">No exams found.</td></tr>
        <?php endif; ?>
        <?php foreach ($exams as $ex): ?>
            <tr class="cursor-pointer" onclick="if(!event.target.closest('a'))Modal.open('<?= url('/exams/' . (int) $ex['id']) ?>')">
                <td class="whitespace-nowrap"><?= e(format_date($ex['exam_date'])) ?></td>
                <td>
                    <a class="font-medium text-slate-800 hover:text-brand-600" href="<?= customer_url((int) $ex['customer_id']) ?>"><?= e($ex['customer_name']) ?></a>
                    <div class="text-xs text-slate-400"><?= e($ex['customer_code']) ?> · <?= e($ex['customer_phone']) ?></div>
                </td>
                <td class="font-mono text-xs"><?= e(Rx::summary($ex)) ?></td>
                <td><?= e($ex['doctor_name'] ?? '—') ?><?= App\Core\Auth::branchId() ? '' : '<div class="text-xs text-slate-400">' . e($ex['branch_name']) . '</div>' ?></td>
                <td><?= $ex['fee_status'] === 'waived' ? '<span class="badge-gray">Waived</span>' : '<span class="badge-yellow">' . money($ex['fee_amount']) . '</span>' ?></td>
                <td class="whitespace-nowrap text-right">
                    <a href="<?= url('/exams/' . (int) $ex['id']) ?>" data-modal class="btn-light btn-sm">View</a>
                    <a href="<?= url('/exams/' . (int) $ex['id'] . '/print') ?>" target="_blank" class="btn-light btn-sm">Print</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php include BASE_DIR . '/app/Views/partials/pagination.php'; ?>
</div>
