<?php

namespace App\Support\Crm;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Role / permission matrix from SRS §2.2. Central Admin passes every check (Gate::before);
 * the other roles are created now so Phase 2 only has to assign them.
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
        'leads.reassign' => [],
        'leads.reopen' => [],
        'customers.view' => [self::INTERNAL_SALES, self::FINANCE_OPS, self::DISTRIBUTOR],
        'customers.manage' => [],
        'quotes.edit' => [self::INTERNAL_SALES, self::DISTRIBUTOR],
        'quotes.send' => [self::INTERNAL_SALES, self::DISTRIBUTOR],
        'quotes.approve' => [],
        'po.upload' => [self::INTERNAL_SALES, self::FINANCE_OPS, self::DISTRIBUTOR],
        'emails.unmatched' => [self::INTERNAL_SALES],
        'whatsapp.send' => [self::INTERNAL_SALES, self::DISTRIBUTOR], // §5.7 optional module
        'crm.settings' => [],
        'audit.view' => [],
        'admin.site' => [], // products, website content, users, settings
        // Phase 2 ERP (SRS §2.2: "Invoicing, Payments & Inventory": Finance full, Sales read-only own, Distributor own)
        'erp.view' => [self::INTERNAL_SALES, self::FINANCE_OPS, self::DISTRIBUTOR],
        'orders.manage' => [self::FINANCE_OPS],
        'invoices.manage' => [self::FINANCE_OPS],
        'payments.manage' => [self::FINANCE_OPS],
        'inventory.view' => [self::INTERNAL_SALES, self::FINANCE_OPS, self::DISTRIBUTOR],
        'inventory.manage' => [self::FINANCE_OPS],
        'inventory.adjust' => [], // stock adjustments are Central Admin only (FR-2P-5.1)
        'rma.manage' => [self::FINANCE_OPS],
        'exports.run' => [self::FINANCE_OPS],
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
