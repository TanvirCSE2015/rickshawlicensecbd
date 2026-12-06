<?php

namespace App\Console\Commands;

use App\Models\Applicant;
use App\Services\JanataPayService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile';

    protected $description = 'Retry unfinished payment records and re-check payments left pending at the gateway';

    public function handle(JanataPayService $svc): int
    {
        $startedAt = microtime(true);
        $this->line('[' . now()->toDateTimeString() . '] payments:reconcile started');

        // 1. Gateway confirmed the money, but the invoice/items are not written yet (no gateway call needed)
        $retried  = 0;
        $retryIds = DB::table('gateway_payment_attempts')
            ->where('status', 'success')->whereNotNull('verified_at')
            ->whereIn('reconciliation_status', ['pending', 'failed'])
            ->where('reconciliation_attempts', '<', 10)
            ->pluck('id');

        $this->line("  invoices to retry: {$retryIds->count()}");

        foreach ($retryIds as $id) {
            $svc->reconcile($id);
            $row = DB::table('gateway_payment_attempts')->where('id', $id)->first(['reconciliation_status', 'reconciliation_error']);
            $this->line("    attempt #{$id} => {$row->reconciliation_status}" . ($row->reconciliation_error ? " ({$row->reconciliation_error})" : ''));
            $retried++;
        }

        // 2. Still "pending" on our side: ask the gateway, but gently.
        //    Only attempts that reached the gateway (have a transaction token), 15 minutes to 7 days old.
        //    How often one attempt is checked depends on its age:
        //      under 1 hour old : every run (the customer may still be paying)
        //      1 to 24 hours    : every 30 minutes
        //      2 to 7 days      : every 6 hours
        $due = DB::table('gateway_payment_attempts')
            ->where('status', 'pending')
            ->whereNotNull('transaction_token')
            ->where('created_at', '<=', now()->subMinutes(15))
            ->where('created_at', '>=', now()->subDays(7))
            ->where(function ($q) {
                // never got a stored answer from the gateway yet: always due (every 10 minutes at most)
                $q->where(fn ($x) => $x->whereNull('gateway_response')
                                    ->where('updated_at', '<=', now()->subMinutes(10)))
                // answered before: check less often as the attempt gets older
                ->orWhere(fn ($x) => $x->where('created_at', '>=', now()->subHour())
                                        ->where('updated_at', '<=', now()->subMinutes(4)))
                ->orWhere(fn ($x) => $x->where('created_at', '<', now()->subHour())
                                        ->where('created_at', '>=', now()->subDay())
                                        ->where('updated_at', '<=', now()->subMinutes(30)))
                ->orWhere(fn ($x) => $x->where('created_at', '<', now()->subDay())
                                        ->where('updated_at', '<=', now()->subHours(6)));
            })
            ->orderByRaw('gateway_response IS NULL DESC')   // attempts never answered go first
            ->orderBy('updated_at')
            ->limit(10)
            ->get();

        $this->line("  attempts due for a gateway check: {$due->count()}");

        $checked = 0;
        $failed  = 0;
        $session = null;   // one gateway login shared by this whole run

        foreach ($due as $attempt) {
            try {
                $session ??= $svc->openSession();
                $r = $svc->verifyAndSave($attempt->reference_id, $session);
                $checked++;

                $code = DB::table('gateway_payment_attempts')->where('id', $attempt->id)->value('gateway_status_code');
                $this->line("    {$attempt->reference_id} (applicant {$attempt->applicant_id}) => {$r['status']}, gateway code " . ($code ?? 'none'));

                // Gateway says it failed or was cancelled: remove the unpaid application
                if (
                    in_array($r['status'], ['failed', 'cancelled'], true)
                    && ($r['payment_type'] ?? null) === 'application_fee'
                ) {
                    Applicant::find($r['applicant_id'])?->discardUnpaid();
                    $this->line("      -> unpaid application {$r['applicant_id']} removed");
                }
            } catch (ConnectionException $e) {
                // Gateway not reachable: do not keep hammering it. Stop this run; the next run tries again.
                $failed++;
                $this->line("    {$attempt->reference_id} (applicant {$attempt->applicant_id}) => CONNECTION ERROR: " . $e->getMessage());
                $this->warn('  gateway unreachable, stopping this run early');
                Log::warning('Payment reconciliation stopped: gateway unreachable', ['error' => $e->getMessage()]);
                DB::table('gateway_payment_attempts')->where('id', $attempt->id)->update(['updated_at' => now()]);
                break;
            } catch (\Throwable $e) {
                $failed++;
                $this->line("    {$attempt->reference_id} (applicant {$attempt->applicant_id}) => ERROR: " . $e->getMessage());
                Log::warning('Payment verification failed during reconciliation', [
                    'reference_id' => $attempt->reference_id,
                    'error'        => $e->getMessage(),
                ]);
                // back off: count this as a try so a failing row does not block newer ones
                DB::table('gateway_payment_attempts')->where('id', $attempt->id)->update(['updated_at' => now()]);
            }

            usleep(500000);   // half a second between gateway checks
        }

        $seconds = round(microtime(true) - $startedAt, 1);
        $this->info("reconcile retried: {$retried}, gateway checked: {$checked}, errors: {$failed}, took {$seconds}s");
        $this->line('');

        return self::SUCCESS;
    }
}
