<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\AuditLog;
use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;

/** Suppliers: list, profile (invoices, payments, balance), add/edit, pay, old debt. */
final class SupplierController extends Controller
{
    public function index(): void
    {
        $q = trim((string) input('q', ''));
        $filter = in_array(input('filter'), ['owing', 'inactive', 'all'], true) ? input('filter') : '';
        $rows = Supplier::list($q, $filter);
        $this->view('suppliers/index', [
            'title'     => 'Suppliers',
            'suppliers' => $rows,
            'q'         => $q,
            'filter'    => $filter,
            'owedTotal' => Supplier::totalOwed(),
        ]);
    }

    public function create(): void
    {
        $this->view('suppliers/form', ['title' => 'New supplier', 'supplier' => null]);
    }

    public function store(): void
    {
        $data = $this->validated(null);
        $opening = (float) input('opening_balance', 0);
        $branchId = $opening > 0 ? $this->requireBranch('/suppliers/create') : null;
        $data['created_by'] = Auth::id();
        $id = Supplier::create($data);
        AuditLog::log('supplier.create', 'supplier', $id, ['name' => $data['name']]);
        if ($opening > 0) {
            try {
                PurchaseService::createOpening($branchId, $id, $opening, (string) input('opening_date', ''), null);
            } catch (\DomainException $e) {
                flash('warning', 'Supplier saved, but the opening balance was not: ' . $e->getMessage());
                redirect('/suppliers/' . $id);
            }
        }
        // "+ New" supplier on Receive goods: select the new supplier there, stay on the page.
        modal_created(['type' => 'supplier', 'id' => $id, 'name' => $data['name']]);
        flash('success', 'Supplier "' . $data['name'] . '" added.');
        redirect('/suppliers/' . $id);
    }

    public function show(int $id): void
    {
        $s = Supplier::find($id) ?? $this->notFound('Supplier not found.');
        if (is_modal_request()) {
            header('X-Modal-Navigate: ' . url('/suppliers/' . $id));
            echo '<div data-modal-fragment></div>';
            exit;
        }
        $this->view('suppliers/show', [
            'title'     => $s['name'],
            'supplier'  => $s,
            'purchases' => Purchase::forSupplier($id),
            'payments'  => Supplier::payments($id),
            'methods'   => PaymentMethod::all(true),
        ]);
    }

    public function edit(int $id): void
    {
        $s = Supplier::find($id) ?? $this->notFound('Supplier not found.');
        $this->view('suppliers/form', ['title' => 'Edit supplier', 'supplier' => $s]);
    }

    public function update(int $id): void
    {
        $s = Supplier::find($id) ?? $this->notFound('Supplier not found.');
        $data = $this->validated($id);
        Supplier::update($id, $data);
        if ($ch = AuditLog::diff($s, $data)) {
            AuditLog::log('supplier.update', 'supplier', $id, $ch);
        }
        flash('success', 'Supplier updated.');
        redirect('/suppliers/' . $id);
    }

    /** Pay the supplier: oldest open invoices are settled first. */
    public function pay(int $id): void
    {
        Supplier::find($id) ?? $this->notFound('Supplier not found.');
        $branchId = $this->requireBranch('/suppliers/' . $id);
        try {
            $pid = PurchaseService::pay($id, $branchId, (int) input('method_id', 0), input('amount', 0), (string) input('reference', ''), (string) input('notes', ''));
        } catch (\DomainException $e) {
            flash('error', $e->getMessage());
            redirect('/suppliers/' . $id);
            return;
        }
        flash('success', 'Payment recorded. You can print the payment voucher below.');
        redirect('/suppliers/' . $id . '?voucher=' . $pid);
    }

    /** Add an old debt (owed before the system) to an existing supplier. */
    public function opening(int $id): void
    {
        Supplier::find($id) ?? $this->notFound('Supplier not found.');
        $branchId = $this->requireBranch('/suppliers/' . $id);
        try {
            PurchaseService::createOpening($branchId, $id, input('amount', 0), (string) input('date', ''), (string) input('notes', ''));
        } catch (\DomainException $e) {
            flash('error', $e->getMessage());
            redirect('/suppliers/' . $id);
            return;
        }
        flash('success', 'Old debt added.');
        redirect('/suppliers/' . $id);
    }

    private function validated(?int $id): array
    {
        $fallback = $id ? "/suppliers/$id/edit" : '/suppliers/create';
        $v = Validator::make($_POST, [
            'name'           => 'required|max:150',
            'contact_person' => 'max:100',
            'phone'          => 'phone',
            'phone2'         => 'phone',
            'email'          => 'max:150',
            'address'        => 'max:255',
            'notes'          => 'max:2000',
            'opening_balance'=> 'numeric|min:0|maxval:10000000',
        ], ['phone2' => 'Second phone', 'opening_balance' => 'Opening balance']);
        if (!$v->fails() && Supplier::nameExists((string) input('name'), $id)) {
            $v->addError('name', 'A supplier with this name already exists.');
        }
        $email = (string) input('email', '');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $v->addError('email', 'Enter a valid email address.');
        }
        if ($v->fails()) {
            $this->failValidation($v->errors(), $fallback);
        }
        return [
            'name'           => preg_replace('/\s+/', ' ', (string) input('name')),
            'contact_person' => input('contact_person') ?: null,
            'phone'          => normalize_phone((string) input('phone', '')),
            'phone2'         => normalize_phone((string) input('phone2', '')),
            'email'          => $email ?: null,
            'address'        => input('address') ?: null,
            'notes'          => input('notes') ?: null,
            'active'         => $id === null ? 1 : (input('active') ? 1 : 0),
        ];
    }
}
