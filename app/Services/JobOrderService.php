<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database as DB;
use App\Models\AuditLog;
use App\Models\Branch;

/**
 * Job orders: in-house lens cutting / fitting for prescription glasses.
 *
 * Flow:  pending → in_workshop → ready → delivered      (cancelled from any open status)
 *        ready → in_workshop is allowed (remake / re-fit).
 * "delivered" requires the sale balance to be 0, unless an Admin overrides with a reason.
 * Every change is written to job_order_status_logs and the audit log.
 */
final class JobOrderService
{
    public const STATUSES = [
        'pending'     => 'Pending',
        'in_workshop' => 'In Workshop',
        'ready'       => 'Ready',
        'delivered'   => 'Delivered',
        'cancelled'   => 'Cancelled',
    ];
    public const BADGES = [
        'pending' => 'badge-gray', 'in_workshop' => 'badge-blue', 'ready' => 'badge-purple',
        'delivered' => 'badge-green', 'cancelled' => 'badge-red',
    ];
    public const OPEN = ['pending', 'in_workshop', 'ready'];

    /** Allowed transitions: from => [to, ...] */
    private const FLOW = [
        'pending'     => ['in_workshop', 'cancelled'],
        'in_workshop' => ['ready', 'cancelled'],
        'ready'       => ['delivered', 'in_workshop', 'cancelled'],
        'delivered'   => [],
        'cancelled'   => [],
    ];

    public static function nextStatuses(string $from): array
    {
        return self::FLOW[$from] ?? [];
    }

    private static function fail(string $msg): void
    {
        throw new \DomainException($msg);
    }

    /** Guess an item's role from its category: frame / lens / other. */
    public static function guessRole(?string $categoryName, bool $isLens): string
    {
        if ($isLens) {
            return 'lens';
        }
        return ($categoryName && stripos($categoryName, 'frame') !== false) ? 'frame' : 'other';
    }

    /**
     * Create a job order for a sale.
     * $items = [sale_item_id => role ('frame'|'lens'|'other')]; empty = auto from categories.
     * Must be called inside or outside a transaction (joins an outer one).
     */
    public static function create(int $saleId, ?int $examId, ?string $promised, ?string $notes, array $items = []): int
    {
        return DB::transaction(function () use ($saleId, $examId, $promised, $notes, $items) {
            $sale = DB::fetch('SELECT * FROM sales WHERE id = ? FOR UPDATE', [$saleId]);
            if (!$sale) {
                self::fail('Sale not found.');
            }
            if ($sale['status'] === 'void') {
                self::fail('This sale was voided.');
            }
            if (!$sale['customer_id']) {
                self::fail('A job order needs a customer (not a walk-in sale).');
            }
            $examId = $examId ?: ((int) $sale['exam_id'] ?: null);
            if (!$examId) {
                self::fail('Attach a prescription: a job order needs the eye exam to cut the lenses.');
            }
            $exam = DB::fetch('SELECT id, customer_id FROM exams WHERE id = ?', [$examId]);
            if (!$exam || (int) $exam['customer_id'] !== (int) $sale['customer_id']) {
                self::fail('The prescription does not belong to this customer.');
            }
            if ($promised !== null && $promised !== '') {
                $d = \DateTime::createFromFormat('Y-m-d', $promised);
                if (!$d || $d->format('Y-m-d') !== $promised) {
                    self::fail('Promised date is not valid.');
                }
                if ($promised < date('Y-m-d')) {
                    self::fail('Promised date cannot be in the past.');
                }
            } else {
                $promised = null;
            }

            // Sale lines with their product category
            $lines = DB::fetchAll(
                'SELECT si.id, si.product_id, c.name AS category_name, c.is_lens
                 FROM sale_items si LEFT JOIN products p ON p.id = si.product_id LEFT JOIN categories c ON c.id = p.category_id
                 WHERE si.sale_id = ?',
                [$saleId]
            );
            $chosen = [];
            foreach ($lines as $l) {
                if (!$l['product_id']) {
                    continue; // exam fee / service lines without product
                }
                if ($items) {
                    $role = $items[$l['id']] ?? null;
                    if ($role === null || $role === '') {
                        continue;
                    }
                    if (!in_array($role, ['frame', 'lens', 'other'], true)) {
                        self::fail('Invalid item role.');
                    }
                } else {
                    $role = self::guessRole($l['category_name'], (bool) $l['is_lens']);
                    if ($role === 'other') {
                        continue;
                    }
                }
                $chosen[(int) $l['id']] = $role;
            }
            if (!in_array('lens', $chosen, true) && !in_array('frame', $chosen, true)) {
                self::fail('Choose at least the frame or lens items for this job.');
            }

            $code = (string) DB::value('SELECT code FROM branches WHERE id = ?', [$sale['branch_id']]);
            $n = Branch::nextSequence((int) $sale['branch_id'], 'job', (int) date('Y'));
            $jobNo = sprintf('JO-%s-%d-%05d', $code, (int) date('Y'), $n);

            $id = DB::insert('job_orders', [
                'branch_id'     => (int) $sale['branch_id'],
                'job_no'        => $jobNo,
                'sale_id'       => $saleId,
                'customer_id'   => (int) $sale['customer_id'],
                'exam_id'       => $examId,
                'status'        => 'pending',
                'promised_date' => $promised,
                'notes'         => $notes ? mb_substr($notes, 0, 2000) : null,
                'created_by'    => Auth::id(),
            ]);
            foreach ($chosen as $itemId => $role) {
                DB::insert('job_order_items', ['job_order_id' => $id, 'sale_item_id' => $itemId, 'item_role' => $role]);
            }
            DB::insert('job_order_status_logs', [
                'job_order_id' => $id, 'from_status' => null, 'to_status' => 'pending', 'note' => 'Job created', 'created_by' => Auth::id(),
            ]);
            return $id;
        });
    }

    /**
     * Move a job to a new status.
     * $override: Admin delivering while a balance remains (reason required in $note).
     */
    public static function changeStatus(int $jobId, string $to, ?string $note, bool $override = false): void
    {
        DB::transaction(function () use ($jobId, $to, $note, $override) {
            $job = DB::fetch('SELECT * FROM job_orders WHERE id = ? FOR UPDATE', [$jobId]);
            if (!$job) {
                self::fail('Job order not found.');
            }
            $from = $job['status'];
            if (!in_array($to, self::nextStatuses($from), true)) {
                self::fail(sprintf('Cannot change a job from "%s" to "%s".', self::STATUSES[$from], self::STATUSES[$to] ?? $to));
            }
            $note = trim((string) $note);
            if ($to === 'cancelled' && mb_strlen($note) < 3) {
                self::fail('Give a reason for cancelling the job.');
            }

            $data = ['status' => $to];
            if ($to === 'delivered') {
                $balance = (float) DB::value('SELECT balance FROM sales WHERE id = ?', [$job['sale_id']]);
                if ($balance > 0.004) {
                    if (!$override) {
                        self::fail('The customer still owes ' . money($balance) . '. Collect the balance before delivery.');
                    }
                    if (!Auth::isAdmin()) {
                        self::fail('Only an Admin can deliver with a balance.');
                    }
                    if (mb_strlen($note) < 3) {
                        self::fail('Give a reason for delivering with a balance.');
                    }
                    $data['override_reason'] = mb_substr($note, 0, 255);
                    AuditLog::log('joborder.deliver_override', 'job_order', $jobId, [
                        'job_no' => $job['job_no'], 'balance' => number_format($balance, 2, '.', ''), 'reason' => $note,
                    ], (int) $job['branch_id']);
                }
                $data['delivered_at'] = date('Y-m-d H:i:s');
                $data['delivered_by'] = Auth::id();
            }

            DB::update('job_orders', $jobId, $data);
            DB::insert('job_order_status_logs', [
                'job_order_id' => $jobId, 'from_status' => $from, 'to_status' => $to,
                'note' => $note !== '' ? mb_substr($note, 0, 255) : null, 'created_by' => Auth::id(),
            ]);
            AuditLog::log('joborder.status', 'job_order', $jobId, [
                'job_no' => $job['job_no'], 'from' => $from, 'to' => $to, 'note' => $note ?: null,
            ], (int) $job['branch_id']);
        });
    }

    /** Called when a sale is voided: cancel its open jobs. */
    public static function cancelForSale(int $saleId, string $reason): void
    {
        $jobs = DB::fetchAll("SELECT id FROM job_orders WHERE sale_id = ? AND status IN ('pending','in_workshop','ready')", [$saleId]);
        foreach ($jobs as $j) {
            self::changeStatus((int) $j['id'], 'cancelled', 'Sale voided: ' . $reason);
        }
    }
}
