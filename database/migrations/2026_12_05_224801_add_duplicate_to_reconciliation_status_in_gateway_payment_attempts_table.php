<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE gateway_payment_attempts
            MODIFY reconciliation_status
            ENUM('pending', 'completed', 'failed', 'duplicate')
            NULL
        ");
    }

    public function down(): void
    {
        // Convert duplicate values before removing the enum option.
        DB::table('gateway_payment_attempts')
            ->where('reconciliation_status', 'duplicate')
            ->update(['reconciliation_status' => 'failed']);

        DB::statement("
            ALTER TABLE gateway_payment_attempts
            MODIFY reconciliation_status
            ENUM('pending', 'completed', 'failed')
            NULL
        ");
    }
};