<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Role-based permission map. Routes declare a permission key; the router
 * rejects the request server-side if the current user's role is not listed.
 * The sidebar uses the same map, so menu and access always agree.
 */
final class Permission
{
    public const ROLES = [
        'admin'   => 'Admin',
        'doctor'  => 'Doctor',
        'cashier' => 'POS (Cashier)',
    ];

    private const MAP = [
        // Phase 0
        'dashboard.view'    => ['admin', 'doctor', 'cashier'],
        'branches.manage'   => ['admin'],
        'users.manage'      => ['admin'],
        'settings.manage'   => ['admin'],
        'audit.view'        => ['admin'],
        // Phase 1
        'customers.view'    => ['admin', 'doctor', 'cashier'],
        'customers.create'  => ['admin', 'doctor', 'cashier'],
        'customers.edit'    => ['admin', 'doctor'],
        'customers.delete'  => ['admin'],
        'exams.view'        => ['admin', 'doctor', 'cashier'],
        'exams.manage'      => ['admin', 'doctor'],
        // Phase 2
        'stock.view'        => ['admin', 'cashier'],
        'products.manage'   => ['admin'],
        'stock.in'          => ['admin'],
        'stock.adjust'      => ['admin'],
        'import.run'        => ['admin'],
        // Suppliers & payables
        'suppliers.manage'  => ['admin'],
        // Phase 3
        'pos.use'           => ['admin', 'cashier'],
        'payments.receive'  => ['admin', 'cashier'],
        'sales.void'        => ['admin'],
        // Phase 4
        'joborders.view'    => ['admin', 'doctor', 'cashier'],
        'joborders.update'  => ['admin', 'cashier'],
        'joborders.override'=> ['admin'],
        // Phase 5
        'reports.view'      => ['admin', 'cashier', 'doctor'], // each report has its own role list (ReportService::REPORTS)
    ];

    public static function allows(?string $role, string $permission): bool
    {
        if ($role === null) {
            return false;
        }
        return in_array($role, self::MAP[$permission] ?? [], true);
    }
}
