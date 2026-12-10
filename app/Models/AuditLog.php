<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;
use App\Core\Database as DB;
use App\Core\Logger;

/**
 * Audit trail. Call AuditLog::log() for: login, sale void, stock adjustments,
 * price changes, user changes, job order status changes, delivery overrides.
 */
final class AuditLog
{
    public static function log(
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        array $details = [],
        ?int $branchId = null,
        ?int $userId = null
    ): void {
        try {
            $user = Auth::user();
            DB::insert('audit_logs', [
                'branch_id'   => $branchId ?? ($user ? (Auth::branchId() ?? (int) $user['branch_id']) : null),
                'user_id'     => $userId ?? ($user['id'] ?? null),
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
                'details'     => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
                'ip_address'  => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                'user_agent'  => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (\Throwable $e) {
            // Never break the user's action because of logging; record the failure instead.
            Logger::error('Audit log failed: ' . $e->getMessage());
        }
    }

    /**
     * Compare two rows and return only the changed fields: [field => [old, new]].
     */
    public static function diff(array $before, array $after, array $ignore = []): array
    {
        $changes = [];
        foreach ($after as $k => $v) {
            if (in_array($k, $ignore, true)) {
                continue;
            }
            $old = $before[$k] ?? null;
            if (is_numeric($old) && is_numeric($v) && abs((float) $old - (float) $v) < 0.00001) {
                continue; // "-0.50" (DB) vs -0.5 (form) is not a change
            }
            if ((string) $old !== (string) $v) {
                $changes[$k] = [$old, $v];
            }
        }
        return $changes;
    }
}
