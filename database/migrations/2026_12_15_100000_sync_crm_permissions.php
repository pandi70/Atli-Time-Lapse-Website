<?php

use App\Support\Crm\Rbac;
use Illuminate\Database\Migrations\Migration;

/** Re-sync the SRS §2.2 role matrix (distributors may now reassign within their own team). */
return new class extends Migration
{
    public function up(): void
    {
        Rbac::sync();
    }

    public function down(): void
    {
        // Permissions are additive; nothing to undo.
    }
};
