<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            // What tel: links dial. The display phone may contain a vanity suffix, e.g. "(2854-ATLI)".
            $table->string('phone_dial', 30)->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', fn (Blueprint $table) => $table->dropColumn('phone_dial'));
    }
};
