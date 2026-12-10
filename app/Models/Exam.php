<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;
use App\Core\Paginator;

/** Eye exams / prescriptions (one record per visit). */
final class Exam
{
    private const SELECT = 'SELECT e.*, c.full_name AS customer_name, c.customer_code, c.phone AS customer_phone,
                                   c.gender, c.date_of_birth, c.age, c.created_at AS customer_created_at,
                                   d.full_name AS doctor_name, b.name AS branch_name
                            FROM exams e
                            JOIN customers c ON c.id = e.customer_id
                            JOIN branches b ON b.id = e.branch_id
                            LEFT JOIN users d ON d.id = e.doctor_id';

    public static function find(int $id): ?array
    {
        return DB::fetch(self::SELECT . ' WHERE e.id = ?', [$id]);
    }

    /** Full history for one customer, newest first (all branches). */
    public static function forCustomer(int $customerId): array
    {
        return DB::fetchAll(self::SELECT . ' WHERE e.customer_id = ? ORDER BY e.exam_date DESC, e.id DESC', [$customerId]);
    }

    /**
     * Exams list with filters: branch (null = all), from/to dates, doctor, customer text.
     * @return array{0: array, 1: Paginator}
     */
    public static function list(?int $branchId, array $f, int $perPage = 25): array
    {
        $where = ['c.deleted_at IS NULL'];
        $p = [];
        if ($branchId) {
            $where[] = 'e.branch_id = ?';
            $p[] = $branchId;
        }
        if (!empty($f['from'])) {
            $where[] = 'e.exam_date >= ?';
            $p[] = $f['from'];
        }
        if (!empty($f['to'])) {
            $where[] = 'e.exam_date <= ?';
            $p[] = $f['to'];
        }
        if (!empty($f['doctor'])) {
            $where[] = 'e.doctor_id = ?';
            $p[] = (int) $f['doctor'];
        }
        if (!empty($f['q'])) {
            $where[] = '(c.full_name LIKE ? OR c.phone LIKE ? OR c.customer_code LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($p, $like, '%' . normalize_phone($f['q']) . '%', $like);
        }
        $w = implode(' AND ', $where);
        $total = (int) DB::value("SELECT COUNT(*) FROM exams e JOIN customers c ON c.id = e.customer_id WHERE $w", $p);
        $pager = new Paginator($total, $perPage);
        $rows = DB::fetchAll(self::SELECT . " WHERE $w ORDER BY e.exam_date DESC, e.id DESC LIMIT {$pager->limit} OFFSET {$pager->offset}", $p);
        return [$rows, $pager];
    }

    public static function create(array $data): int
    {
        return DB::insert('exams', $data);
    }

    public static function update(int $id, array $data): void
    {
        DB::update('exams', $id, $data);
    }

    public static function countToday(?int $branchId): int
    {
        return (int) DB::value(
            'SELECT COUNT(*) FROM exams WHERE exam_date = CURDATE()' . ($branchId ? ' AND branch_id = ?' : ''),
            $branchId ? [$branchId] : []
        );
    }

    /** Doctors (and admins) who can be recorded as examiner, id => name. */
    public static function doctorOptions(?int $branchId): array
    {
        $rows = DB::fetchAll(
            "SELECT id, full_name FROM users WHERE active = 1 AND role IN ('doctor','admin')"
            . ($branchId ? ' AND (branch_id = ? OR role = \'admin\')' : '') . ' ORDER BY role DESC, full_name',
            $branchId ? [$branchId] : []
        );
        return array_column($rows, 'full_name', 'id');
    }
}
