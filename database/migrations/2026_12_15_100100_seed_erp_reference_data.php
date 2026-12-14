<?php

use App\Support\Crm\Rbac;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Phase 2 activation: ERP permissions for each role and the Central Warehouse (Chennai). */
return new class extends Migration
{
    public function up(): void
    {
        Rbac::sync();

        if (! DB::table('stock_locations')->where('code', config('erp.central_warehouse.code'))->exists()) {
            DB::table('stock_locations')->insert([
                'code' => config('erp.central_warehouse.code'),
                'name' => config('erp.central_warehouse.name'),
                'type' => 'warehouse',
                'state_id' => DB::table('states')->where('gst_code', '33')->value('id'),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('stock_locations')->where('code', config('erp.central_warehouse.code'))->delete();
    }
};
