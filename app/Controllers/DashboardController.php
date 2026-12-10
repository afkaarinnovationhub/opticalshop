<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Exam;
use App\Models\JobOrder;
use App\Models\Sale;
use App\Services\Stock;

/**
 * Role-aware dashboard. Everything is limited to the working branch
 * (Admin with "All branches" sees totals across branches).
 */
final class DashboardController extends Controller
{
    public function index(): void
    {
        $b = Auth::branchId();
        $bw = fn (string $col) => $b ? " AND $col = " . (int) $b : '';
        $d = [
            'title'  => 'Dashboard',
            'branch' => $b ? Branch::find($b) : null,
            'exams_today'     => Exam::countToday($b),
            'customers_today' => Customer::countRegisteredToday($b),
            'jobs'            => JobOrder::counts($b),
        ];

        // Job lists: ready for pickup + overdue
        $d['ready'] = DB::fetchAll(
            "SELECT j.id, j.job_no, j.promised_date, c.full_name, c.phone, s.balance
             FROM job_orders j JOIN customers c ON c.id = j.customer_id JOIN sales s ON s.id = j.sale_id
             WHERE j.status = 'ready'" . $bw('j.branch_id') . ' ORDER BY j.updated_at LIMIT 8'
        );
        $d['overdue'] = DB::fetchAll(
            "SELECT j.id, j.job_no, j.promised_date, j.status, c.full_name
             FROM job_orders j JOIN customers c ON c.id = j.customer_id
             WHERE j.status IN ('pending','in_workshop') AND j.promised_date < CURDATE()" . $bw('j.branch_id') . ' ORDER BY j.promised_date LIMIT 8'
        );

        if (can('pos.use')) {
            $d['sales'] = Sale::todayStats($b);
            $d['by_method'] = DB::fetchAll(
                "SELECT m.name, SUM(p.amount) AS amount FROM payments p JOIN sales s ON s.id = p.sale_id
                 JOIN payment_methods m ON m.id = p.payment_method_id
                 WHERE s.status <> 'void' AND DATE(p.created_at) = CURDATE()" . $bw('p.branch_id') . '
                 GROUP BY m.id, m.name ORDER BY amount DESC'
            );
            $d['outstanding'] = (float) DB::value(
                "SELECT COALESCE(SUM(balance), 0) FROM sales WHERE status IN ('partial','unpaid')" . $bw('branch_id')
            );
            // Last 14 days of net sales for the bar chart (missing days = 0)
            $rows = DB::fetchAll(
                "SELECT DATE(created_at) AS d, SUM(total) AS t, COUNT(*) AS n FROM sales
                 WHERE status <> 'void' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)" . $bw('branch_id') . ' GROUP BY DATE(created_at)'
            );
            $map = array_column($rows, null, 'd');
            $d['trend'] = [];
            for ($i = 13; $i >= 0; $i--) {
                $day = date('Y-m-d', strtotime("-$i days"));
                $d['trend'][] = ['day' => $day, 'total' => (float) ($map[$day]['t'] ?? 0), 'count' => (int) ($map[$day]['n'] ?? 0)];
            }
            $d['recent'] = DB::fetchAll(
                "SELECT s.id, s.invoice_no, s.total, s.balance, s.status, s.created_at, c.full_name
                 FROM sales s LEFT JOIN customers c ON c.id = s.customer_id WHERE 1=1" . $bw('s.branch_id') . ' ORDER BY s.id DESC LIMIT 6'
            );
        }
        if (can('suppliers.manage')) {
            $d['payables'] = \App\Models\Supplier::totalOwed();
        }
        if (can('stock.view')) {
            $low = Stock::lowStock($b);
            $d['low_count'] = count($low);
            $d['low'] = array_slice($low, 0, 6);
        }
        if (can('exams.view')) {
            $d['exams'] = DB::fetchAll(
                "SELECT e.id, e.exam_date, e.created_at, c.full_name, c.id AS customer_id, u.full_name AS doctor
                 FROM exams e JOIN customers c ON c.id = e.customer_id LEFT JOIN users u ON u.id = e.doctor_id
                 WHERE e.exam_date = CURDATE()" . $bw('e.branch_id')
                . (Auth::role() === 'doctor' ? ' AND e.doctor_id = ' . (int) Auth::id() : '') . ' ORDER BY e.id DESC LIMIT 8'
            );
        }
        $this->view('dashboard/index', $d);
    }

    /** Admin top-bar branch switcher. */
    public function switchBranch(): void
    {
        if (!Auth::isAdmin()) {
            $this->forbidden();
        }
        $id = (int) input('branch_id', 0);
        if ($id && !Branch::find($id)) {
            flash('error', 'Unknown branch.');
            back('/');
        }
        Auth::switchBranch($id ?: null);
        flash('success', $id ? 'Switched to ' . Branch::find($id)['name'] . '.' : 'Viewing all branches.');
        back('/');
    }
}
