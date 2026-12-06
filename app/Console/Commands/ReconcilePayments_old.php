<?php

namespace App\Console\Commands;

use App\Models\Applicant;
use App\Services\JanataPayService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReconcilePayments_old extends Command
{
    protected $signature = 'payments:reconcile';

    protected $description = 'Retry unfinished payment records and re-check payments left pending at the gateway';

    public function handle(JanataPayService $svc): int
    {
        // 1. Gateway confirmed the money, but the invoice/items are not written yet
        $retried = 0;
        DB::table('gateway_payment_attempts')
            ->where('status', 'success')->whereNotNull('verified_at')
            ->whereIn('reconciliation_status', ['pending', 'failed'])
            ->where('reconciliation_attempts', '<', 10)
            ->pluck('id')
            ->each(function ($id) use ($svc, &$retried) {
                $svc->reconcile($id);
                $retried++;
            });

        // 2. Still "pending" on our side: ask the gateway what really happened.
        //    - only attempts that actually reached the gateway (have a transaction token)
        //    - first 24 hours: checked on every run; day 2 to 7: once every 6 hours; after 7 days: left for a person
        //    - at most 50 per run, oldest-checked first, so one run can never take too long
        $checked = 0;
        DB::table('gateway_payment_attempts')
            ->where('status', 'pending')
            ->whereNotNull('transaction_token')
            ->where('created_at', '<=', now()->subMinutes(15))
            ->where('created_at', '>=', now()->subDays(7))
            ->where('updated_at', '<=', now()->subMinutes(4))
            ->where(function ($q) {
                $q->where('created_at', '>=', now()->subDay())
                  ->orWhere('updated_at', '<=', now()->subHours(6));
            })
            ->orderBy('updated_at')
            ->limit(50)
            ->get()
            ->each(function ($attempt) use ($svc, &$checked) {
                try {
                    $r = $svc->verifyAndSave($attempt->reference_id);
                    $checked++;

                    // Gateway says it failed or was cancelled: remove the unpaid application
                    if (
                        in_array($r['status'], ['failed', 'cancelled'], true)
                        && ($r['payment_type'] ?? null) === 'application_fee'
                    ) {
                        Applicant::find($r['applicant_id'])?->discardUnpaid();
                    }
                } catch (\Throwable $e) {
                    Log::warning('Payment verification failed during reconciliation', [
                        'reference_id' => $attempt->reference_id,
                        'error'        => $e->getMessage(),
                    ]);
                }
            });

        $this->info("reconcile retried: {$retried}, gateway checked: {$checked}");

        return self::SUCCESS;
    }
}