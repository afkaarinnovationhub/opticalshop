<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Paginator;
use App\Models\Branch;

/** Admin: read-only audit log viewer with filters and CSV export. */
final class AuditController extends Controller
{
    public function index(): void
    {
        $date = fn ($v, $d) => (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) ? $v : $d;
        $f = [
            'from'   => $date(input('from'), date('Y-m-d', strtotime('-30 days'))),
            'to'     => $date(input('to'), date('Y-m-d')),
            'user'   => (int) input('user', 0),
            'action' => (string) input('action', ''),
            'branch' => (int) input('branch', 0),
            'q'      => trim((string) input('q', '')),
        ];
        $w = ['a.created_at >= ?', 'a.created_at <= ?'];
        $p = [$f['from'] . ' 00:00:00', $f['to'] . ' 23:59:59'];
        if ($f['user']) { $w[] = 'a.user_id = ?'; $p[] = $f['user']; }
        if ($f['branch']) { $w[] = 'a.branch_id = ?'; $p[] = $f['branch']; }
        if ($f['action'] !== '') {
            // "sale" matches sale.void etc.; an exact action like "login.failed" matches itself.
            $w[] = '(a.action = ? OR a.action LIKE ?)';
            array_push($p, $f['action'], $f['action'] . '.%');
        }
        if ($f['q'] !== '') {
            $w[] = '(a.details LIKE ? OR a.entity_type LIKE ? OR a.ip_address LIKE ?)';
            array_push($p, '%' . $f['q'] . '%', '%' . $f['q'] . '%', '%' . $f['q'] . '%');
        }
        $where = implode(' AND ', $w);
        $from = 'FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id LEFT JOIN branches b ON b.id = a.branch_id';
        $select = "SELECT a.*, u.full_name AS user_name, u.username, b.name AS branch_name $from WHERE $where ORDER BY a.id DESC";

        if (input('export') === 'csv') {
            $rows = DB::fetchAll($select . ' LIMIT 20000', $p);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="mwo-audit-' . $f['from'] . '_' . $f['to'] . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'User', 'Branch', 'Action', 'Entity', 'Entity ID', 'Details', 'IP']);
            foreach ($rows as $r) {
                fputcsv($out, [$r['created_at'], $r['user_name'] ?? '', $r['branch_name'] ?? '', $r['action'], $r['entity_type'], $r['entity_id'], $r['details'], $r['ip_address']]);
            }
            fclose($out);
            exit;
        }

        $total = (int) DB::value("SELECT COUNT(*) $from WHERE $where", $p);
        $pager = new Paginator($total, 50);
        $rows = DB::fetchAll($select . " LIMIT {$pager->limit} OFFSET {$pager->offset}", $p);

        $this->view('audit/index', [
            'title'    => 'Audit log',
            'rows'     => $rows,
            'pager'    => $pager,
            'f'        => $f,
            'users'    => array_column(DB::fetchAll('SELECT id, full_name FROM users ORDER BY full_name'), 'full_name', 'id'),
            'actions'  => array_column(DB::fetchAll('SELECT DISTINCT action FROM audit_logs ORDER BY action'), 'action'),
            'branches' => Branch::options(false),
        ]);
    }
}
