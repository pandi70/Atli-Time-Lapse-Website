<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Every public form now asks for first name, last name and mobile number.
 * The existing "name" column is kept (full name) so admin lists and search keep working.
 */
return new class extends Migration
{
    private array $nameTables = ['contact_messages', 'partner_applications', 'service_requests', 'warranty_registrations'];

    public function up(): void
    {
        foreach ($this->nameTables as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->string('first_name', 40)->nullable()->after('name');
                $t->string('last_name', 40)->nullable()->after('first_name');
                if (! Schema::hasColumn($table, 'phone')) {
                    $t->string('phone', 20)->nullable()->after('last_name');
                }
            });

            // Split existing full names: first word = first name, the rest = last name.
            DB::table($table)->whereNull('first_name')->orderBy('id')->each(function ($row) use ($table) {
                $parts = preg_split('/\s+/', trim((string) $row->name), 2);
                DB::table($table)->where('id', $row->id)->update([
                    'first_name' => mb_substr($parts[0] ?? '', 0, 40) ?: null,
                    'last_name' => isset($parts[1]) ? mb_substr($parts[1], 0, 40) : null,
                ]);
            });
        }

        Schema::table('quote_requests', function (Blueprint $t) {
            $t->string('phone', 20)->nullable()->after('business_email');
        });
    }

    public function down(): void
    {
        foreach ($this->nameTables as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->dropColumn(['first_name', 'last_name']);
                if (in_array($table, ['contact_messages', 'partner_applications'], true)) {
                    $t->dropColumn('phone');
                }
            });
        }

        Schema::table('quote_requests', fn (Blueprint $t) => $t->dropColumn('phone'));
    }
};
