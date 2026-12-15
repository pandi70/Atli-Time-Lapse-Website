<?php

namespace App\Support\Crm;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Role / permission matrix from SRS §2.2. Central Admin passes every check (Gate::before);
 * the other roles get the Phase 1 CRM permissions below.
 */
class Rbac
{
    public const CENTRAL_ADMIN = 'central_admin';
    public const INTERNAL_SALES = 'internal_sales';
    public const FINANCE_OPS = 'finance_ops';
    public const DISTRIBUTOR = 'distributor';

    public const ROLES = [
        self::CENTRAL_ADMIN => 'Central Admin',
        self::INTERNAL_SALES => 'Internal Sales',
        self::FINANCE_OPS => 'Finance / Ops',
        self::DISTRIBUTOR => 'State Distributor',
    ];

    public const PERMISSIONS = [
        'leads.view' => [self::INTERNAL_SALES, self::FINANCE_OPS, self::DISTRIBUTOR],
        'leads.create' => [self::INTERNAL_SALES, self::DISTRIBUTOR],
        'leads.update' => [self::INTERNAL_SALES, self::DISTRIBUTOR],
        'leads.reassign' => [self::DISTRIBUTOR], // distributors: within their own users only (enforced in LeadController::assign)
        'leads.reopen' => [],
        'customers.view' => [self::INTERNAL_SALES, self::FINANCE_OPS, self::DISTRIBUTOR],
        'customers.manage' => [],
        'quotes.edit' => [self::INTERNAL_SALES, self::DISTRIBUTOR],
        'quotes.send' => [self::INTERNAL_SALES, self::DISTRIBUTOR],
        'quotes.approve' => [],
        'po.upload' => [self::INTERNAL_SALES, self::FINANCE_OPS, self::DISTRIBUTOR],
        'emails.unmatched' => [self::INTERNAL_SALES],
        'crm.settings' => [],
        'audit.view' => [],
        'admin.site' => [], // products, website content, users, settings
    ];

    public static function sync(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(self::ROLES) as $role) {
            Role::findOrCreate($role, 'web');
        }

        foreach (self::PERMISSIONS as $permission => $roles) {
            Permission::findOrCreate($permission, 'web');
            foreach ($roles as $role) {
                Role::findByName($role, 'web')->givePermissionTo($permission);
            }
        }

        Role::findByName(self::CENTRAL_ADMIN, 'web')->syncPermissions(array_keys(self::PERMISSIONS));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
