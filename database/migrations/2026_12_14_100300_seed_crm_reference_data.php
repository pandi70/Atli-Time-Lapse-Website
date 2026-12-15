<?php

use App\Support\Crm\India;
use App\Support\Crm\Rbac;
use App\Support\Crm\Terms;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Reference data the CRM cannot run without: States/UTs with GST codes, roles and
 * permissions, the CRM settings row; every existing admin becomes Central Admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        foreach (India::states() as $code => [$name, $isUt]) {
            DB::table('states')->updateOrInsert(['gst_code' => $code], [
                'name' => $name, 'is_union_territory' => $isUt, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        Rbac::sync();

        $adminRoleId = DB::table('roles')->where('name', Rbac::CENTRAL_ADMIN)->value('id');
        foreach (DB::table('users')->pluck('id') as $userId) {
            DB::table('model_has_roles')->insertOrIgnore([
                'role_id' => $adminRoleId, 'model_type' => \App\Models\User::class, 'model_id' => $userId,
            ]);
        }

        if (! DB::table('crm_settings')->exists()) {
            $company = DB::table('company_settings')->first();
            $terms = Terms::defaultTerms();

            DB::table('crm_settings')->insert([
                'work_days' => json_encode([1, 2, 3, 4, 5, 6]),
                'seller_state_id' => DB::table('states')->where('gst_code', config('crm.default_seller_state_code'))->value('id'),
                'seller_legal_name' => $company->company_name ?? 'ATLI India',
                'seller_address' => $company->address ?? null,
                'standard_terms' => $terms,
                'standard_terms_hash' => Terms::hash($terms),
                'internal_alert_emails' => $company->sales_email ?? ($company->support_email ?? null),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('crm_settings')->delete();
    }
};
