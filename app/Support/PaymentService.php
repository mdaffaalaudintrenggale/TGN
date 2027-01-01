<?php

namespace App\Support;

use App\Mail\TicketConfirmed;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class PaymentService
{
    /**
     * Mark a registration as paid, assign the next participant number, and
     * email the ticket (with QR and pickup info) once.
     */
    public function confirm(Registration $registration, string $method = 'manual', ?string $reference = null): Registration
    {
        $registration = DB::transaction(function () use ($registration, $method, $reference): Registration {
            /** @var Registration $locked */
            $locked = Registration::query()->whereKey($registration->id)->lockForUpdate()->firstOrFail();

            Event::query()->whereKey($locked->event_id)->lockForUpdate()->first();

            $participantNumber = $locked->participant_number;

            if ($participantNumber === null) {
                $participantNumber = ((int) Registration::query()
                    ->where('event_id', $locked->event_id)
                    ->max('participant_number')) + 1;
            }

            $payload = [
                'payment_status' => Registration::PAYMENT_PAID,
                'payment_method' => $method,
                'participant_number' => $participantNumber,
            ];

            if ($locked->status !== Registration::STATUS_ATTENDED) {
                $payload['status'] = Registration::STATUS_CONFIRMED;
            }

            if ($locked->paid_at === null) {
                $payload['paid_at'] = now();
            }

            if ($reference !== null && $reference !== '') {
                $payload['payment_reference'] = $reference;
            }

            $locked->update($payload);

            return $locked->fresh('event');
        });

        if ($registration->ticket_email_sent_at === null) {
            $this->sendTicketEmail($registration);
        }

        return $registration->refresh();
    }

    public function sendTicketEmail(Registration $registration): bool
    {
        try {
            Mail::to($registration->email)->send(new TicketConfirmed($registration));

            $registration->forceFill(['ticket_email_sent_at' => now()])->save();

            return true;
        } catch (Throwable $exception) {
            Log::warning('Email tiket peserta gagal dikirim.', [
                'registration' => $registration->code,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    public function midtransEnabled(): bool
    {
        return filled(config('payment.midtrans.server_key'))
            && filled(config('payment.midtrans.client_key'));
    }

    public function createSnapTransaction(Registration $registration): string
    {
        $serverKey = trim((string) config('payment.midtrans.server_key'));
        $clientKey = trim((string) config('payment.midtrans.client_key'));

        if ($serverKey === '' || $clientKey === '') {
            throw new RuntimeException('Pembayaran Midtrans belum dikonfigurasi.');
        }

        $registration->loadMissing('event');
        $event = $registration->event;

        if (! $event) {
            throw new RuntimeException('Event untuk pendaftaran ini sudah tidak tersedia.');
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $registration->code,
                'gross_amount' => (int) $event->price,
            ],
            'item_details' => [[
                'id' => (string) $event->id,
                'price' => (int) $event->price,
                'quantity' => 1,
                'name' => Str::limit($event->title, 50, ''),
            ]],
            'customer_details' => [
                'first_name' => Str::limit($registration->full_name, 60, ''),
                'email' => $registration->email,
                'phone' => $registration->phone,
            ],
            'callbacks' => [
                'finish' => route('registrations.ticket', $registration->code),
                'error' => route('payment.show', $registration->code),
            ],
            'expiry' => [
                'unit' => 'hours',
                'duration' => 24,
            ],
        ];

        $endpoint = rtrim((string) config('payment.midtrans.snap_url'), '/').'/snap/v1/transactions';

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(max(1, (int) config('payment.midtrans.timeout', 15)))
                ->post($endpoint, $payload);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Midtrans tidak bisa dihubungi.', previous: $exception);
        }

        $redirectUrl = $response->json('redirect_url');

        if (! $response->successful() || ! is_string($redirectUrl) || $redirectUrl === '') {
            throw new RuntimeException('Midtrans menolak transaksi (HTTP '.$response->status().').');
        }

        $registration->update([
            'payment_method' => 'midtrans',
            'payment_reference' => $registration->code,
            'payment_url' => $redirectUrl,
        ]);

        return $redirectUrl;
    }

    /**
     * Handle a Midtrans HTTP notification. Signature is verified before any
     * registration data is changed so forged notifications are rejected.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleMidtransNotification(array $payload): void
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');
        $serverKey = trim((string) config('payment.midtrans.server_key'));

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '' || $serverKey === '') {
            throw new InvalidArgumentException('Notifikasi Midtrans tidak lengkap.');
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        if (! hash_equals($expected, $signature)) {
            throw new InvalidArgumentException('Signature Midtrans tidak valid.');
        }

        $registration = Registration::query()->where('code', $orderId)->first();

        if (! $registration) {
            throw (new ModelNotFoundException)->setModel(Registration::class);
        }

        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');
        $transactionId = isset($payload['transaction_id']) ? (string) $payload['transaction_id'] : null;

        if (in_array($transactionStatus, ['capture', 'settlement'], true)) {
            if ($fraudStatus === 'challenge') {
                if (! $registration->isPaid()) {
                    $registration->update([
                        'payment_status' => Registration::PAYMENT_REVIEW,
                        'payment_method' => 'midtrans',
                        'payment_reference' => $transactionId,
                    ]);
                }

                return;
            }

            if ($fraudStatus === 'deny') {
                if (! $registration->isPaid()) {
                    $registration->update([
                        'payment_status' => Registration::PAYMENT_FAILED,
                        'payment_method' => 'midtrans',
                        'payment_reference' => $transactionId,
                    ]);
                }

                return;
            }

            $this->confirm($registration, 'midtrans', $transactionId);

            return;
        }

        if (in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true)) {
            if (! $registration->isPaid()) {
                $registration->update([
                    'payment_status' => Registration::PAYMENT_FAILED,
                    'payment_method' => 'midtrans',
                    'payment_reference' => $transactionId,
                ]);
            }

            return;
        }

        if (! $registration->isPaid() && $transactionId !== null && $transactionId !== '') {
            $registration->update([
                'payment_method' => 'midtrans',
                'payment_reference' => $transactionId,
            ]);
        }
    }
}
