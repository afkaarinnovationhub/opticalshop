<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Exam;
use App\Services\Prescription;

/**
 * Exams. Doctors/admins record; everyone with exams.view can see and print.
 * Exam history is visible from any branch (clinical continuity); editing is
 * limited to exams of the user's own branch (admins: any).
 */
final class ExamController extends Controller
{
    public function index(): void
    {
        $f = [
            'from'   => (string) input('from', date('Y-m-d')),
            'to'     => (string) input('to', date('Y-m-d')),
            'doctor' => (string) input('doctor', ''),
            'q'      => (string) input('q', ''),
        ];
        foreach (['from', 'to'] as $k) {
            if ($f[$k] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$k])) {
                $f[$k] = '';
            }
        }
        [$exams, $pager] = Exam::list(Auth::branchId(), $f);
        $this->view('exams/index', [
            'title'   => 'Exams',
            'exams'   => $exams,
            'pager'   => $pager,
            'f'       => $f,
            'doctors' => Exam::doctorOptions(Auth::branchId()),
        ]);
    }

    public function create(): void
    {
        $customerId = (int) input('customer_id', 0);
        if (!$customerId) {
            // Step 1: pick the customer.
            $q = (string) input('q', '');
            // No search yet: show the most recently registered customers to pick from.
            [$customers] = Customer::search($q, $q !== '' ? 15 : 8);
            $this->view('exams/pick_customer', ['title' => 'New exam', 'customers' => $customers, 'q' => $q]);
            return;
        }
        $customer = Customer::find($customerId) ?? $this->notFound('Customer not found.');
        $this->requireBranch('/customers/' . $customerId);

        $previous = Exam::forCustomer($customerId)[0] ?? null;
        $this->view('exams/form', [
            'title'    => 'New exam',
            'exam'     => null,
            'customer' => $customer,
            'previous' => $previous,
            'doctors'  => Exam::doctorOptions(Auth::branchId()),
            'examFee'  => (float) setting('exam_fee', 0),
        ]);
    }

    public function store(): void
    {
        $customerId = (int) input('customer_id', 0);
        $customer = Customer::find($customerId) ?? $this->notFound('Customer not found.');
        $branchId = $this->requireBranch('/customers/' . $customerId);

        $data = $this->validated('/exams/create?customer_id=' . $customerId);
        $data += [
            'branch_id'   => $branchId,
            'customer_id' => $customerId,
            'fee_amount'  => number_format((float) setting('exam_fee', 0), 2, '.', ''),
            'created_by'  => Auth::id(),
        ];
        $id = Exam::create($data);

        flash('success', 'Exam saved for ' . $customer['full_name'] . '.');
        redirect('/exams/' . $id);
    }

    public function show(int $id): void
    {
        $exam = Exam::find($id) ?? $this->notFound('Exam not found.');
        $this->view('exams/show', [
            'title'   => 'Exam · ' . $exam['customer_name'],
            'exam'    => $exam,
            'canEdit' => $this->canEdit($exam),
        ]);
    }

    public function edit(int $id): void
    {
        $exam = Exam::find($id) ?? $this->notFound('Exam not found.');
        if (!$this->canEdit($exam)) {
            $this->forbidden('This exam belongs to another branch.');
        }
        $this->view('exams/form', [
            'title'    => 'Edit exam',
            'exam'     => $exam,
            'customer' => Customer::find((int) $exam['customer_id']),
            'previous' => null,
            'doctors'  => Exam::doctorOptions((int) $exam['branch_id']),
            'examFee'  => (float) $exam['fee_amount'],
        ]);
    }

    public function update(int $id): void
    {
        $exam = Exam::find($id) ?? $this->notFound('Exam not found.');
        if (!$this->canEdit($exam)) {
            $this->forbidden('This exam belongs to another branch.');
        }
        $data = $this->validated("/exams/$id/edit", $exam);
        Exam::update($id, $data);
        $changes = AuditLog::diff($exam, $data);
        if ($changes) {
            AuditLog::log('exam.update', 'exam', $id, $changes, (int) $exam['branch_id']);
        }
        flash('success', 'Exam updated.');
        redirect('/exams/' . $id);
    }

    /** Printable prescription (A5 default, ?size=a4). */
    public function print(int $id): void
    {
        $exam = Exam::find($id) ?? $this->notFound('Exam not found.');
        $branch = Branch::find((int) $exam['branch_id']);
        $this->view('exams/print', [
            'title'  => 'Prescription ' . $exam['customer_code'],
            'exam'   => $exam,
            'branch' => $branch,
            'logo'   => Branch::logoFor($branch),
            'size'   => input('size') === 'a4' ? 'a4' : 'a5',
        ], null);
    }

    private function canEdit(array $exam): bool
    {
        return can('exams.manage') && (Auth::isAdmin() || (int) $exam['branch_id'] === Auth::branchId());
    }

    private function validated(string $fallback, ?array $existing = null): array
    {
        [$rx, $errors] = Prescription::validate($_POST);

        $date = (string) input('exam_date', date('Y-m-d'));
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date || $date > date('Y-m-d')) {
            $errors['exam_date'] = 'Enter a valid exam date (not in the future).';
        }

        $recommendation = (string) input('recommendation', '');
        if ($recommendation !== '' && !isset(Prescription::RECOMMENDATIONS[$recommendation])) {
            $errors['recommendation'] = 'Choose a valid recommendation.';
        }
        $remarks = (string) input('remarks', '');
        if (mb_strlen($remarks) > 2000) {
            $errors['remarks'] = 'Remarks are too long.';
        }
        $fee = (string) input('fee_status', 'charged');
        if ($existing && $existing['fee_sale_id']) {
            $fee = $existing['fee_status']; // already billed in POS - cannot change here
        } elseif (!in_array($fee, ['charged', 'waived'], true)) {
            $errors['fee_status'] = 'Choose whether the exam fee is charged or waived.';
        }

        // Examiner: a doctor records themselves; an admin may pick the doctor.
        $doctorId = Auth::role() === 'doctor' ? Auth::id() : (int) input('doctor_id', 0);
        if (Auth::role() !== 'doctor') {
            $allowed = Exam::doctorOptions($existing ? (int) $existing['branch_id'] : Auth::branchId());
            if (!isset($allowed[$doctorId])) {
                $errors['doctor_id'] = 'Choose the examining doctor.';
            }
        }
        if ($existing && Auth::role() === 'doctor') {
            $doctorId = (int) $existing['doctor_id'] ?: Auth::id(); // editing never changes the examiner
        }

        if ($errors) {
            $this->failValidation($errors, $fallback);
        }

        return $rx + [
            'exam_date'      => $date,
            'doctor_id'      => $doctorId,
            'recommendation' => $recommendation ?: null,
            'remarks'        => $remarks ?: null,
            'fee_status'     => $fee,
        ];
    }
}
