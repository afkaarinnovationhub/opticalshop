<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Models\Branch;
use App\Models\Exam;
use App\Models\JobOrder;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Services\JobOrderService;

/** Job orders: board, detail, create from sale, status workflow, job card print. */
final class JobOrderController extends Controller
{
    public function index(): void
    {
        $f = [
            'q'       => (string) input('q', ''),
            'status'  => in_array(input('status'), ['delivered', 'cancelled', 'all'], true) ? input('status') : '',
            'overdue' => (bool) input('overdue'),
        ];
        $branchId = Auth::branchId();
        $data = ['title' => 'Job orders', 'f' => $f, 'counts' => JobOrder::counts($branchId)];
        if ($f['status'] === '') {
            $data['board'] = JobOrder::board($branchId, $f);
        } else {
            [$data['rows'], $data['pager']] = JobOrder::list($branchId, $f);
        }
        $this->view('jobs/index', $data);
    }

    public function show(int $id): void
    {
        $job = $this->findAllowed($id);
        $this->view('jobs/show', [
            'title'    => 'Job ' . $job['job_no'],
            'job'      => $job,
            'items'    => JobOrder::items($id),
            'logs'     => JobOrder::logs($id),
            'exam'     => $job['exam_id'] ? Exam::find((int) $job['exam_id']) : null,
            'methods'  => PaymentMethod::all(true),
            'sale'     => Sale::find((int) $job['sale_id']),
        ]);
    }

    /** Form: create a job order for an existing sale. */
    public function create(int $saleId): void
    {
        $sale = Sale::find($saleId) ?? $this->notFound('Sale not found.');
        $this->assertBranch((int) $sale['branch_id']);
        $lines = DB::fetchAll(
            'SELECT si.*, c.name AS category_name, c.is_lens FROM sale_items si
             LEFT JOIN products p ON p.id = si.product_id LEFT JOIN categories c ON c.id = p.category_id
             WHERE si.sale_id = ? AND si.product_id IS NOT NULL ORDER BY si.id',
            [$saleId]
        );
        $this->view('jobs/create', [
            'title'  => 'New job order',
            'sale'   => $sale,
            'lines'  => $lines,
            'exams'  => $sale['customer_id'] ? Exam::forCustomer((int) $sale['customer_id']) : [],
            'jobs'   => JobOrder::forSale($saleId),
        ]);
    }

    public function store(int $saleId): void
    {
        $sale = Sale::find($saleId) ?? $this->notFound('Sale not found.');
        $this->assertBranch((int) $sale['branch_id']);
        $roles = array_filter((array) ($_POST['role'] ?? []), fn ($r) => $r !== '');
        try {
            $id = JobOrderService::create($saleId, (int) input('exam_id', 0) ?: null, (string) input('promised_date', ''),
                (string) input('notes', ''), $roles ?: ['__none__' => '']);
        } catch (\DomainException $e) {
            flash('error', $e->getMessage());
            redirect('/sales/' . $saleId . '/job');
            return;
        }
        flash('success', 'Job order created.');
        redirect('/job-orders/' . $id);
    }

    public function status(int $id): void
    {
        $job = $this->findAllowed($id);
        $to = (string) input('to', '');
        try {
            JobOrderService::changeStatus($id, $to, (string) input('note', ''), (bool) input('override'));
        } catch (\DomainException $e) {
            flash('error', $e->getMessage());
            back('/job-orders/' . $id);
            return;
        }
        flash('success', $job['job_no'] . ' → ' . (JobOrderService::STATUSES[$to] ?? $to) . '.');
        back('/job-orders/' . $id);
    }

    /** Printable workshop job card (A5). */
    public function card(int $id): void
    {
        $job = $this->findAllowed($id);
        $branch = Branch::find((int) $job['branch_id']);
        $this->view('jobs/card', [
            'title'  => $job['job_no'],
            'job'    => $job,
            'items'  => JobOrder::items($id),
            'exam'   => $job['exam_id'] ? Exam::find((int) $job['exam_id']) : null,
            'branch' => $branch,
        ], null);
    }

    /** Non-admins only see / change jobs of their own branch. */
    private function findAllowed(int $id): array
    {
        $job = JobOrder::find($id) ?? $this->notFound('Job order not found.');
        $this->assertBranch((int) $job['branch_id']);
        return $job;
    }

    private function assertBranch(int $branchId): void
    {
        if (!Auth::isAdmin() && $branchId !== Auth::branchId()) {
            $this->forbidden('This job belongs to another branch.');
        }
    }
}
