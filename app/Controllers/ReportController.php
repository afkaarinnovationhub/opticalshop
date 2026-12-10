<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Services\ReportService;

/**
 * Reports. Admin: any branch or all branches. Other roles: always their own branch.
 * Every report can be exported to CSV (?export=csv).
 */
final class ReportController extends Controller
{
    public function index(): void
    {
        $reports = array_filter(ReportService::REPORTS, fn ($r, $k) => ReportService::allowed($k), ARRAY_FILTER_USE_BOTH);
        $this->view('reports/index', ['title' => 'Reports', 'reports' => $reports]);
    }

    public function show(string $key): void
    {
        if (!isset(ReportService::REPORTS[$key])) {
            $this->notFound('Unknown report.');
        }
        if (!ReportService::allowed($key)) {
            $this->forbidden('You do not have access to this report.');
        }
        $f = $this->filters();
        $data = ReportService::run($key, $f);
        [$title] = ReportService::REPORTS[$key];

        if (input('export') === 'csv') {
            AuditLog::log('report.export', 'report', null, ['report' => $key, 'from' => $f['from'], 'to' => $f['to'], 'branch' => $f['branch']]);
            $this->csv($key, $title, $f, $data);
        }

        $this->view('reports/show', [
            'title'    => $title,
            'key'      => $key,
            'meta'     => ReportService::REPORTS[$key],
            'f'        => $f,
            'report'   => $data,
            'branches' => Auth::isAdmin() ? Branch::options(false) : [],
        ]);
    }

    private function filters(): array
    {
        $date = fn ($v, $d) => (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v)) ? $v : $d;
        $from = $date(input('from'), date('Y-m-01'));
        $to = $date(input('to'), date('Y-m-d'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        if (Auth::isAdmin()) {
            // Explicit choice in the filter wins; otherwise follow the top-bar branch.
            $raw = $_GET['branch'] ?? null;
            $branch = $raw === null ? Auth::branchId() : ((int) $raw ?: null);
        } else {
            $branch = Auth::branchId(); // non-admins: own branch only, never "all"
        }
        return [
            'from'   => $from,
            'to'     => $to,
            'branch' => $branch,
            'group'  => input('group') === 'month' ? 'month' : 'day',
            'by'     => input('by') === 'category' ? 'category' : 'product',
        ];
    }

    private function csv(string $key, string $title, array $f, array $data): void
    {
        $branchName = $f['branch'] ? (Branch::find((int) $f['branch'])['code'] ?? 'branch') : 'all';
        $name = sprintf('mwo-%s-%s-%s_%s.csv', $key, $branchName, $f['from'], $f['to']);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // Excel-friendly UTF-8
        fputcsv($out, array_map(fn ($c) => $c[0], $data['columns']));
        $fmt = function ($v, string $type) {
            if ($v === null || $v === '') {
                return '';
            }
            return match ($type) {
                'money' => number_format((float) $v, 2, '.', ''),
                'pct'   => number_format((float) $v, 1, '.', ''),
                'int'   => (string) (int) $v,
                default => (string) $v,
            };
        };
        $rows = $data['rows'];
        if ($data['totals']) {
            $rows[] = $data['totals'];
        }
        foreach ($rows as $r) {
            $line = [];
            foreach ($data['columns'] as $k => [, $type]) {
                $line[] = $fmt($r[$k] ?? '', is_numeric($r[$k] ?? null) ? $type : 'text');
            }
            fputcsv($out, $line);
        }
        foreach ($data['summary'] ?? [] as $label => $v) {
            fputcsv($out, [$label, number_format((float) $v, 2, '.', '')]);
        }
        fclose($out);
        exit;
    }
}
