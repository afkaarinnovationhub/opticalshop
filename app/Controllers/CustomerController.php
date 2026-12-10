<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Exam;

final class CustomerController extends Controller
{
    public function index(): void
    {
        $q = (string) input('q', '');
        [$customers, $pager] = Customer::search($q);
        $this->view('customers/index', [
            'title'     => 'Customers',
            'customers' => $customers,
            'pager'     => $pager,
            'q'         => $q,
        ]);
    }

    public function create(): void
    {
        $this->view('customers/form', [
            'title'    => 'New customer',
            'customer' => null,
            'next'     => input('next') === 'exam' ? 'exam' : '',
            'prefill'  => ['phone' => (string) input('phone', ''), 'full_name' => (string) input('name', '')],
        ]);
    }

    public function store(): void
    {
        $branchId = $this->requireBranch('/customers');
        $data = $this->validated(null);
        $data['branch_id'] = $branchId;
        $data['created_by'] = Auth::id();
        $id = Customer::create($data);

        flash('success', 'Customer registered: ' . Customer::code($id) . '.');
        if (input('next') === 'exam' && can('exams.manage')) {
            redirect('/exams/create?customer_id=' . $id);
        }
        redirect(customer_url($id));
    }

    /**
     * Customer profile - a normal full page, addressed by customer code (/customers/C-000123).
     * Old numeric links (/customers/12) redirect to the code URL. When reached from inside the
     * modal (e.g. after saving), the modal is told to navigate to this page instead.
     */
    public function show($key): void
    {
        $c = is_int($key) ? Customer::find($key)
            : (preg_match('/^C-(\d{1,9})$/i', (string) $key, $m) ? Customer::find((int) $m[1]) : null);
        if (!$c) {
            $this->notFound('Customer not found.');
        }
        $id = (int) $c['id'];
        if (is_modal_request()) {
            header('X-Modal-Navigate: ' . customer_url($id));
            echo '<div data-modal-fragment></div>';
            exit;
        }
        if (is_int($key)) {
            redirect(customer_url($id));
        }
        $this->view('customers/show', [
            'title'     => $c['full_name'],
            'customer'  => $c,
            'exams'     => Exam::forCustomer($id),
            'sales'     => Customer::sales($id),
            'jobs'      => Customer::jobOrders($id),
            'balance'   => Customer::outstandingBalance($id),
        ]);
    }

    public function edit(int $id): void
    {
        $c = Customer::find($id) ?? $this->notFound('Customer not found.');
        $this->view('customers/form', ['title' => 'Edit customer', 'customer' => $c, 'next' => '', 'prefill' => []]);
    }

    public function update(int $id): void
    {
        $c = Customer::find($id) ?? $this->notFound('Customer not found.');
        $data = $this->validated($id);
        Customer::update($id, $data);
        $changes = AuditLog::diff($c, $data);
        if ($changes) {
            AuditLog::log('customer.update', 'customer', $id, $changes);
        }
        flash('success', 'Customer updated.');
        redirect(customer_url($id));
    }

    public function destroy(int $id): void
    {
        $c = Customer::find($id) ?? $this->notFound('Customer not found.');
        if (Customer::outstandingBalance($id) > 0) {
            flash('error', 'This customer still owes money and cannot be deleted.');
            redirect(customer_url($id));
        }
        Customer::softDelete($id);
        AuditLog::log('customer.delete', 'customer', $id, ['code' => $c['customer_code'], 'name' => $c['full_name']]);
        flash('success', 'Customer ' . $c['customer_code'] . ' deleted.');
        redirect('/customers');
    }

    /** JSON search for the POS customer picker. */
    public function searchJson(): void
    {
        $q = trim((string) input('q', ''));
        if ($q === '') {
            $this->json([]);
        }
        [$rows] = Customer::search($q, 10);
        $this->json(array_map(fn ($c) => [
            'id' => (int) $c['id'], 'code' => $c['customer_code'], 'name' => $c['full_name'], 'phone' => $c['phone'],
        ], $rows));
    }

    /** JSON quick registration from the POS (name + phone). */
    public function quickStore(): void
    {
        $branchId = \App\Core\Auth::branchId();
        if (!$branchId) {
            $this->json(['error' => 'Choose a branch first.'], 422);
        }
        $name = preg_replace('/\s+/', ' ', trim((string) input('full_name', '')));
        $phone = normalize_phone((string) input('phone', ''));
        if ($name === '' || mb_strlen($name) > 150) {
            $this->json(['error' => 'Enter the customer name.'], 422);
        }
        if (!$phone || !preg_match('/^\+?\d{6,20}$/', $phone)) {
            $this->json(['error' => 'Enter a valid phone number.'], 422);
        }
        if (!input('confirm_duplicate') && ($dupes = Customer::findByPhone($phone))) {
            $this->json(['duplicates' => array_map(fn ($c) => [
                'id' => (int) $c['id'], 'code' => $c['customer_code'], 'name' => $c['full_name'], 'phone' => $c['phone'],
            ], $dupes)], 409);
        }
        $id = Customer::create(['full_name' => $name, 'phone' => $phone, 'branch_id' => $branchId, 'created_by' => \App\Core\Auth::id()]);
        $this->json(['id' => $id, 'code' => Customer::code($id), 'name' => $name, 'phone' => $phone]);
    }

    private function validated(?int $id): array
    {
        $fallback = $id ? "/customers/$id/edit" : '/customers/create';
        $v = Validator::make($_POST, [
            'full_name'     => 'required|max:150',
            'phone'         => 'required|phone',
            'phone2'        => 'phone',
            'gender'        => 'in:' . implode(',', array_keys(Customer::GENDERS)),
            'age'           => 'integer|min:0|maxval:120',
            'address'       => 'max:255',
            'notes'         => 'max:2000',
        ], ['full_name' => 'Full name', 'phone2' => 'Alternative phone']);

        $dob = (string) input('date_of_birth', '');
        if ($dob !== '') {
            $d = \DateTime::createFromFormat('Y-m-d', $dob);
            if (!$d || $d->format('Y-m-d') !== $dob || $d > new \DateTime('today') || (int) $d->format('Y') < 1900) {
                $v->addError('date_of_birth', 'Enter a valid date of birth (not in the future).');
            }
        }
        if ($v->fails()) {
            $this->failValidation($v->errors(), $fallback);
        }

        $phone = normalize_phone((string) input('phone'));

        // Warn about an existing customer with the same phone (families often share one,
        // so the user may confirm and continue).
        $phoneChanged = !$id || (Customer::find($id)['phone'] ?? null) !== $phone;
        if ($phoneChanged && !input('confirm_duplicate')) {
            $dupes = Customer::findByPhone($phone, $id);
            if ($dupes) {
                Session::flash('duplicates', $dupes);
                $this->failValidation(['phone' => 'This phone number is already registered. Check the list below or tick "Register anyway".'], $fallback);
            }
        }

        return [
            'full_name'     => preg_replace('/\s+/', ' ', (string) input('full_name')),
            'phone'         => $phone,
            'phone2'        => normalize_phone((string) input('phone2', '')),
            'gender'        => input('gender') ?: null,
            'date_of_birth' => $dob ?: null,
            'age'           => ($dob === '' && input('age') !== '' && input('age') !== null) ? (int) input('age') : null,
            'address'       => input('address') ?: null,
            'notes'         => input('notes') ?: null,
        ];
    }
}
