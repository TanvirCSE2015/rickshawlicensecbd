<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use RuntimeException;
use phpseclib3\Crypt\PublicKeyLoader;
use phpseclib3\Crypt\RSA;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\ConnectionException;

class JanataPayService
{
    private bool $patient = false;

    /** Allow retries on connection errors. Only for background jobs: a customer must never wait for them. */
    public function patient(): static
    {
        $this->patient = true;
        return $this;
    }
    /*
    |--------------------------------------------------------------------------
    | 1. Start a payment
    |--------------------------------------------------------------------------
    */

    public function startPayment(
        int $applicantId,
        string $paymentType,
        int $amount,
        ?int $createdBy = null,
        ?array $items = null
    ): string {
        $allowedTypes = [
            'application_fee',
            'license_fee',
            'fee_refund',
        ];

        if (!in_array($paymentType, $allowedTypes, true)) {
            throw new RuntimeException('Invalid payment type.');
        }

        if ($amount <= 0) {
            throw new RuntimeException('Payment amount must be greater than zero.');
        }

        $app = DB::table('applicants')->where('id', $applicantId)->first(['applicant_name','nid_no','phone']);
        if (!$app) throw new RuntimeException('Applicant does not exist.');

        // Generate a unique reference for this payment attempt.
        $referenceId = 'REF-' . strtoupper(Str::random(20));
        
        if ($items === null) {
            if ($paymentType !== 'application_fee') {
                throw new RuntimeException('Payment items are required for this payment type.');
            }
            $items = [['fee_type' => 'application_fee', 'amount' => $amount]];
        }

        if (round(array_sum(array_column($items, 'amount')), 2) !== round($amount, 2)) {
            throw new RuntimeException('Payment items do not add up to the amount.');
        }

        $attemptId = DB::table('gateway_payment_attempts')->insertGetId([
            'applicant_id' => $applicantId,
            'reference_id' => $referenceId,
            'payment_type' => $paymentType,
            'amount' => $amount,
            'items' => json_encode($items),
            'currency' => config('janatapay.currency'),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
            'applicant_snapshot' => json_encode(
                ['name' => $app->applicant_name, 'nid' => $app->nid_no, 'phone' => $app->phone],
                JSON_UNESCAPED_UNICODE
            ),
        ]);

        // Reuse existing gateway credentials until they expire.
        $credentials = $this->getCredentials();

        $aesKey = $credentials['aes_key'];
        $accessToken = $credentials['access_token'];

        $payload = [
            'merchantUid' => config('janatapay.merchant_uid'),
            'amount' => $amount,
            'currency' => config('janatapay.currency'),
            'description' => ucfirst(str_replace('_', ' ', $paymentType)),
            'referenceId' => $referenceId,
            'accessToken' => $accessToken,
        ];

        $response = $this->postEncrypted(
            '/jbagg/api/transaction/tokenize',
            $payload,
            $aesKey
        );

        $paymentUrl = $response['url'] ?? null;
        $transactionToken = $response['transactionToken'] ?? null;

        if (!$paymentUrl || !$transactionToken) {
            throw new RuntimeException(
                'JanataPay did not return a payment URL or transaction token.'
            );
        }

        // Store the credentials required for later verification.
        DB::table('gateway_payment_attempts')
            ->where('id', $attemptId)
            ->update([
                'transaction_token' => $transactionToken,
                'payment_url' => $paymentUrl,
                'aes_key_encrypted' => Crypt::encryptString(
                    $aesKey
                ),
                'access_token_encrypted' => Crypt::encryptString(
                    $accessToken
                ),
                'updated_at' => now(),
            ]);

        return $paymentUrl;
    }

    /** One place for the connection settings: IPv4 only, longer connect time, optional retry on connection errors. */
    private function http(bool $retry = false): PendingRequest
    {
        $retry = $retry && $this->patient;   // retries only when a background job asked for them
        
        return Http::connectTimeout(15)
            ->timeout((int) config('janatapay.timeout', 30))
            ->withOptions(['force_ip_resolve' => 'v4'])
            ->retry($retry ? 3 : 1, 1500, fn ($e) => $e instanceof ConnectionException, throw: false)
            ->acceptJson()
            ->asJson();
    }
    /*
    |--------------------------------------------------------------------------
    | 2. Authenticate with JanataPay
    |--------------------------------------------------------------------------
    */
    
    private function getCredentials(): array
    {
        
        // Generate a random 256-bit AES key and encode it as Base64.
        $aesKey = base64_encode(random_bytes(32));

        // Authentication payload: AES key is NOT included here.
        $payload = [
            'merchantUid'      => config('janatapay.merchant_uid'),
            'merchantUsername' => config('janatapay.merchant_username'),
            'merchantPassword' => config('janatapay.merchant_password'),
        ];

        // GatewayCrypto encrypts using the decoded 32-byte AES key.
        $encryptedData = $this->aesEncrypt(
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            base64_decode($aesKey, true)
        );

        // RSA encrypt the Base64 AES key.
        $encryptedAesKey = $this->rsaEncrypt($aesKey);

        // $res = Http::timeout(config('janatapay.timeout'))
        //     ->acceptJson()->asJson()
        //     ->post(rtrim(config('janatapay.base_url'), '/') . '/jbagg/api/auth', [
        //         'merchant' => base64_encode(config('janatapay.merchant_uid')),
        //         'key'      => $encryptedAesKey,
        //         'data'     => $encryptedData,
        //     ]);
        $res = $this->http(true)
            ->post(rtrim(config('janatapay.base_url'), '/') . '/jbagg/api/auth', [
                'merchant' => base64_encode(config('janatapay.merchant_uid')),
                'key'      => $encryptedAesKey,
                'data'     => $encryptedData,
            ]);

        if ($res->failed()) {
            Log::error('JanataPay HTTP error', ['endpoint' => '/jbagg/api/auth', 'status' => $res->status(), 'body' => Str::limit($res->body(), 500)]);
            throw new RuntimeException('JanataPay auth returned HTTP ' . $res->status());
        }
        $response = $res->json();

        if (empty($response['data'])) {
            throw new RuntimeException(
                'JanataPay authentication response does not contain encrypted data.'
            );
        }

        $decrypted = json_decode(
            $this->aesDecrypt(
                $response['data'],
                base64_decode($aesKey, true)
            ),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $accessToken = $decrypted['accessToken'] ?? null;

        if (!$accessToken) {
            throw new RuntimeException(
                'JanataPay authentication failed: access token missing.'
            );
        }

        // $expiresIn = max(120, (int) ($decrypted['expiresIn'] ?? 3600));

        $credentials = [
            'aes_key' => $aesKey,
            'access_token' => $accessToken,
        ];

        // Cache::put(
        //     'janatapay_credentials',
        //     Crypt::encrypt($credentials),
        //     now()->addSeconds(max(60, $expiresIn - 60))
        // );

        return $credentials;
    }



    /*
    |--------------------------------------------------------------------------
    | 3. Send encrypted API request
    |--------------------------------------------------------------------------
    */

    
    private function postEncrypted(
        string $endpoint,
        array $payload,
        string $aesKey,
        bool $retry = false
    ): array {
        $aesKey = base64_decode($aesKey, true);
        $encryptedData = $this->aesEncrypt(
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            $aesKey
        );

        $accessToken = $payload['accessToken'] ?? null;

        $requestBody = [
            'data' => $encryptedData,
        ];

        if ($accessToken !== null) {
            $requestBody['accessToken'] = $accessToken;
        }

        // $res = Http::timeout(config('janatapay.timeout'))
        //     ->acceptJson()->asJson()
        //     ->post(rtrim(config('janatapay.base_url'), '/') . $endpoint, $requestBody);
        $res = $this->http($retry)
            ->post(rtrim(config('janatapay.base_url'), '/') . $endpoint, $requestBody);

        if ($res->failed()) {
            Log::error('JanataPay HTTP error', ['endpoint' => $endpoint, 'status' => $res->status(), 'body' => Str::limit($res->body(), 500)]);
            throw new RuntimeException("JanataPay {$endpoint} returned HTTP {$res->status()}");
        }
        $response = $res->json();

        if (empty($response['data'])) {
            throw new RuntimeException(
                "JanataPay returned an invalid response from {$endpoint}."
            );
        }

        $decrypted = $this->aesDecrypt(
            $response['data'],
            $aesKey
        );

        return json_decode(
            $decrypted,
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }



    /*
    |--------------------------------------------------------------------------
    | 4. AES-256-GCM encryption
    |--------------------------------------------------------------------------
    */

    private function aesEncrypt(string $plainText, string $key): string
    {
        $iv = random_bytes(12);
        $tag = '';

        $cipherText = openssl_encrypt(
            $plainText,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16
        );

        if ($cipherText === false) {
            throw new RuntimeException('AES encryption failed.');
        }

        // Format: IV (12 bytes) + ciphertext + authentication tag (16 bytes).
        return base64_encode($iv . $cipherText . $tag);
    }


    /*
    |--------------------------------------------------------------------------
    | 5. AES-256-GCM decryption
    |--------------------------------------------------------------------------
    */

    private function aesDecrypt(string $encrypted, string $key): string
    {
        $raw = base64_decode($encrypted, true);

        if ($raw === false || strlen($raw) < 28) {
            throw new RuntimeException('Invalid encrypted response.');
        }

        $iv = substr($raw, 0, 12);
        $tag = substr($raw, -16);
        $cipherText = substr($raw, 12, -16);

        $plainText = openssl_decrypt(
            $cipherText,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            ''
        );

        if ($plainText === false) {
            throw new RuntimeException('AES response decryption failed.');
        }

        return $plainText;
    }


    /*
    |--------------------------------------------------------------------------
    | 6. RSA-OAEP SHA-256 encryption
    |--------------------------------------------------------------------------
    */

    private function rsaEncrypt(string $plainText): string
    {
        $rawPublicKey = trim(config('janatapay.public_key'));

        if (!$rawPublicKey) {
            throw new RuntimeException('JanataPay public key is missing.');
        }

        // The guide says the supplied key is raw Base64.
        // Wrap it directly; do not Base64-decode it first.
        $pem = "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split($rawPublicKey, 64, "\n")
            . "-----END PUBLIC KEY-----";

        $publicKey = PublicKeyLoader::load($pem)
            ->withPadding(RSA::ENCRYPTION_OAEP)
            ->withHash('sha256')
            ->withMGFHash('sha256');

        return base64_encode($publicKey->encrypt($plainText));
    }

    public function openSession(): array
    {
        return $this->getCredentials();
    }
    /*
    |--------------------------------------------------------------------------
    | 7. Verify payment and save records
    |--------------------------------------------------------------------------
    */

    public function verifyAndSave(string $referenceId, ?array $session = null): array
    {
        $attempt = DB::table('gateway_payment_attempts')
            ->where('reference_id', $referenceId)
            ->first();

        if (!$attempt) {
            throw new RuntimeException('Payment reference was not found.');
        }

        // Already verified: only retry reconciliation if it is incomplete
        if ($attempt->status === 'success' && $attempt->verified_at) {
            $this->reconcile($attempt->id);
            return $this->result($attempt->id);
        }

        // Idempotency: do not insert payment records twice.
        if ($attempt->status === 'success' && $attempt->payment_info_id) {
            return [
                'status' => 'success',
                'payment_info_id' => $attempt->payment_info_id,
                'applicant_id' => $attempt->applicant_id,
                'payment_type'    => $attempt->payment_type,
            ];
        }

        // if (!$attempt->transaction_token || !$attempt->aes_key_encrypted) {
        //     throw new RuntimeException('Payment attempt is missing verification data.');
        // }

        // $aesKey = Crypt::decryptString(
        //     $attempt->aes_key_encrypted
        // );

        // $keyBytes = base64_decode($aesKey, true);

        // if ($keyBytes === false || strlen($keyBytes) !== 32) {
        //     throw new RuntimeException('Stored AES key is invalid.');
        // }

        // $accessToken = Crypt::decryptString(
        //     $attempt->access_token_encrypted
        // );


        // $payload = [
        //     'merchantUid' => config('janatapay.merchant_uid'),
        //     'referenceId' => $attempt->reference_id,
        //     'transactionToken' => $attempt->transaction_token,
        //     'accessToken' => $accessToken,
        // ];

        // $response = $this->postEncrypted(
        //     '/jbagg/api/transaction/verify',
        //     $payload,
        //     $aesKey
        // );

        if (!$attempt->transaction_token) {
            throw new RuntimeException('Payment attempt is missing verification data.');
        }

        $response = $this->callVerify($attempt, $session);
        
        $data = $response['data'] ?? [];

        $gatewayStatusCode = (string) ($data['transactionStatusCode'] ?? '');
        $gatewayAmount = $data['amount'] ?? null;
        $ftNumber = $data['ftNumber'] ?? null;
        
        $successCode  = (string) config('janatapay.status_codes.success');
        $failedCode   = (string) config('janatapay.status_codes.failed');
        $canceledCode = (string) config('janatapay.status_codes.canceled');

        $isSuccessful  = $gatewayStatusCode === $successCode;
        $amountMatches = $gatewayAmount !== null
            && round((float) $gatewayAmount, 2) === round((float) $attempt->amount, 2);

        // Money taken but the amount is different: never call it failed. Keep it for a person to check.
        if ($isSuccessful && !$amountMatches) {
            Log::critical('JanataPay amount mismatch on a successful payment', [
                'reference_id' => $attempt->reference_id, 'ft_number' => $ftNumber,
                'expected' => $attempt->amount, 'gateway_amount' => $gatewayAmount,
            ]);
            DB::table('gateway_payment_attempts')->where('id', $attempt->id)->update([
                'gateway_status_code'  => $gatewayStatusCode,
                'ft_number'            => $ftNumber,
                'gateway_response'     => json_encode($response),
                'reconciliation_error' => "AMOUNT MISMATCH: expected {$attempt->amount}, gateway {$gatewayAmount}",
                'updated_at'           => now(),
            ]);
            return ['status' => 'pending', 'applicant_id' => $attempt->applicant_id, 'payment_type' => $attempt->payment_type];
        }

        if (!$isSuccessful) {
            // Only an explicit, non-empty failed/canceled code is final.
            $final = array_filter([$failedCode, $canceledCode], fn ($c) => $c !== '');

            // initiated / sent to gateway / empty / unknown code: not final, touch nothing
            if ($gatewayStatusCode === '' || !in_array($gatewayStatusCode, $final, true)) {
                DB::table('gateway_payment_attempts')->where('id', $attempt->id)
                    ->update(['gateway_status_code' => $gatewayStatusCode !== '' ? $gatewayStatusCode : $attempt->gateway_status_code,'ft_number' => $ftNumber,
                    'gateway_response' => json_encode($response), 'updated_at' => now()]);
                return ['status' => 'pending', 'applicant_id' => $attempt->applicant_id, 'payment_type' => $attempt->payment_type];
            }

            $status = $gatewayStatusCode === $canceledCode ? 'cancelled' : 'failed';

            DB::table('gateway_payment_attempts')->where('id', $attempt->id)->update([
                'status' => $status, 'gateway_status_code' => $gatewayStatusCode, 'ft_number' => $ftNumber,
                'gateway_response' => json_encode($response), 'verified_at' => now(), 'updated_at' => now(),
            ]);

            return [
                'status' => $status, 'gateway_status_code' => $gatewayStatusCode, 'amount_matches' => $amountMatches,
                'applicant_id' => $attempt->applicant_id, 'payment_type' => $attempt->payment_type,
            ];
        }

        DB::transaction(function () use ($attempt, $response, $gatewayStatusCode, $ftNumber) {
            $locked = DB::table('gateway_payment_attempts')->where('id', $attempt->id)->lockForUpdate()->first();
            if ($locked->status === 'success' && $locked->verified_at) return;   // duplicate callback

            DB::table('gateway_payment_attempts')->where('id', $attempt->id)->update([
                'status'                => 'success',
                'gateway_status_code'   => $gatewayStatusCode,
                'ft_number'             => $ftNumber,
                'gateway_response'      => json_encode($response),
                'verified_at'           => now(),
                'reconciliation_status' => 'pending',
                'reconciliation_error'  => null,
                'updated_at'            => now(),
            ]);
        }, 5);

        // STEP 2: apply it to the business records (separate transaction)
        $this->reconcile($attempt->id);

        return $this->result($attempt->id);
    }
    private function callVerify(object $attempt, ?array $session = null): array
    {
        for ($try = 1; $try <= 2; $try++) {
            $cred = ($try === 1 && $session) ? $session : $this->getCredentials();

            try {
                return $this->postEncrypted('/jbagg/api/transaction/verify', [
                    'merchantUid'      => config('janatapay.merchant_uid'),
                    'referenceId'      => $attempt->reference_id,
                    'transactionToken' => $attempt->transaction_token,
                    'accessToken'      => $cred['access_token'],
                ], $cred['aes_key'], true); // true = retry on connection errors
            } catch (RuntimeException $e) {
                // Retry once only for a token problem; anything else is a real error
                $tokenProblem = stripos($e->getMessage(), 'expired') !== false
                            || str_contains($e->getMessage(), 'HTTP 401');
                if ($try === 2 || !$tokenProblem) {
                    throw $e;
                }
            }
        }
    }
    public function reconcile(int $attemptId): void
    {
        $a = DB::table('gateway_payment_attempts')->where('id', $attemptId)->first();
        if (!$a || $a->status !== 'success' || !$a->verified_at) return;
        if ($a->reconciliation_status === 'completed') return;

        DB::table('gateway_payment_attempts')->where('id', $attemptId)->increment('reconciliation_attempts');

        try {
            DB::transaction(function () use ($attemptId) {
                $a = DB::table('gateway_payment_attempts')->where('id', $attemptId)->lockForUpdate()->first();

                if ($a->status !== 'success' || !$a->verified_at) {
                    throw new RuntimeException('Payment is not successfully verified.');
                }
                if ($a->reconciliation_status === 'completed') return;
                if (!$a->applicant_id) {
                    throw new RuntimeException('Applicant no longer exists. Payer: ' . ($a->applicant_snapshot ?? 'unknown'));
                }

                $dupFeeType = match ($a->payment_type) {
                    'application_fee' => 'application_fee',
                    'license_fee'     => 'yearly_fee',
                    default           => null,          // fee_refund: no guard
                };

                if ($dupFeeType) {
                    DB::table('applicants')->where('id', $a->applicant_id)->lockForUpdate()->first();

                    $alreadyPaid = DB::table('payment_items')
                        ->join('payment_infos', 'payment_infos.id', '=', 'payment_items.payment_info_id')
                        ->where('payment_infos.applicant_id', $a->applicant_id)
                        ->where('payment_infos.status', 'success')
                        ->where('payment_infos.type', 'payment')
                        ->where('payment_items.fee_type', $dupFeeType)
                        ->exists();

                    if ($alreadyPaid) {
                        DB::table('gateway_payment_attempts')->where('id', $attemptId)->update([
                            'reconciliation_status' => 'duplicate',
                            'reconciliation_error'  => "DUPLICATE: {$dupFeeType} already paid. Refund this payment. Payer: " . ($a->applicant_snapshot ?? 'unknown'),
                            'updated_at'            => now(),
                        ]);
                        return;
                    }
                }
                $now   = now();
                $items = json_decode($a->items ?? 'null', true);
                if (!$items) {
                    if ($a->payment_type !== 'application_fee') {
                        throw new RuntimeException('Payment items are missing for this payment.');
                    }
                    $items = [['fee_type' => 'application_fee', 'amount' => $a->amount]];
                }

                if (round(array_sum(array_column($items, 'amount')), 2) !== round((float) $a->amount, 2)) {
                    throw new RuntimeException('Payment items do not add up to the verified amount.');
                }

                $paymentInfoId = DB::table('payment_infos')->insertGetId([
                    'applicant_id'     => $a->applicant_id,
                    'invoice_no'       => $this->nextInvoiceNo(),
                    'type' => $a->payment_type === 'fee_refund' ? 'refund' : 'payment',
                    'status'           => 'success',
                    'total_amount'     => $a->amount,
                    'currency'         => $a->currency,
                    'payment_date'     => $now->toDateString(),
                    'ref_id'           => $a->reference_id,
                    'transaction_id'   => $a->ft_number,
                    'payment_url'      => $a->payment_url,
                    'gateway_response' => $a->gateway_response,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);

                foreach ($items as $i) {
                    DB::table('payment_items')->insert([
                        'payment_info_id' => $paymentInfoId,
                        'fee_type'        => $i['fee_type'],
                        'amount'          => $i['amount'],
                        'fee_date'        => $now->toDateString(),
                        'created_at'      => $now,
                        'updated_at'      => $now,
                    ]);
                }


                // Any other business effect of this payment goes here
                if ($a->payment_type === 'license_fee') {
                    $applicant = \App\Models\Applicant::lockForUpdate()->find($a->applicant_id);

                    if ($applicant && $applicant->status === 'selected') {
                        $applicant->status = 'approved';
                        $applicant->save();          // Eloquent save, so booted() -> updated fires
                    } elseif ($applicant && $applicant->status !== 'approved') {
                        // Paid, but the status is something unexpected (e.g. rejected after payment started).
                        // Do not overwrite it. Keep the invoice and flag it for a person.
                        Log::warning('License fee paid but applicant status not approved', [
                            'applicant_id' => $applicant->id, 'status' => $applicant->status, 'attempt_id' => $a->id,
                        ]);
                    }
                }

                DB::table('gateway_payment_attempts')->where('id', $attemptId)->update([
                    'payment_info_id'       => $paymentInfoId,
                    'reconciliation_status' => 'completed',
                    'reconciled_at'         => $now,
                    'reconciliation_error'  => null,
                    'updated_at'            => $now,
                ]);
            }, 5);

        } catch (\Throwable $e) {
            // outside the failed transaction, so this update is kept
            DB::table('gateway_payment_attempts')->where('id', $attemptId)->where('status', 'success')
                ->update(['reconciliation_status' => 'failed', 'reconciliation_error' => $e->getMessage()]);
            Log::error('Payment reconciliation failed.', ['attempt_id' => $attemptId, 'message' => $e->getMessage()]);
        }
    }

    private function result(int $attemptId): array
    {
        $a = DB::table('gateway_payment_attempts')->where('id', $attemptId)->first();
        return [
            'status'          => 'success',
            'payment_info_id' => $a->payment_info_id,
            'applicant_id'    => $a->applicant_id,
            'payment_type'    => $a->payment_type,
            'reconciled'      => $a->reconciliation_status === 'completed',
        ];
    }
    private function nextInvoiceNo(): string
    {
        $year   = (int) now()->format('Y');
        $prefix = "INV-{$year}-";

        // Highest number already used this year (covers invoices imported from the old payments table)
        $existing = (int) DB::table('payment_infos')
            ->where('invoice_no', 'like', $prefix . '%')
            ->selectRaw("MAX(CAST(SUBSTRING_INDEX(invoice_no, '-', -1) AS UNSIGNED)) AS m")
            ->value('m');

        // Create the year's counter row if it doesn't exist yet (safe if two requests race here)
        DB::table('invoice_sequences')->insertOrIgnore(['year' => $year, 'last_number' => $existing]);

        // Lock the counter row so no other payment can take a number until we commit
        $seq  = DB::table('invoice_sequences')->where('year', $year)->lockForUpdate()->first();
        $next = max($seq->last_number, $existing) + 1;

        DB::table('invoice_sequences')->where('year', $year)->update(['last_number' => $next]);

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
