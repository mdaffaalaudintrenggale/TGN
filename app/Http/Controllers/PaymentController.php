<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Support\ImageUploader;
use App\Support\PaymentService;
use App\Support\SiteSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly ImageUploader $imageUploader,
    ) {}

    public function show(string $code): View
    {
        $registration = $this->findRegistration($code);
        $site = SiteSettings::all();

        return view('registrations.payment', [
            'registration' => $registration,
            'payment' => $site['payment'],
            'copy' => $site['copy']['registration'],
            'midtransEnabled' => $this->payments->midtransEnabled(),
        ]);
    }

    public function submitProof(Request $request, string $code): RedirectResponse
    {
        $registration = $this->findRegistration($code);

        if ($registration->isPaid()) {
            return redirect()
                ->route('registrations.ticket', $registration->code)
                ->with('success', 'Pembayaran sudah dikonfirmasi. Tiket Anda siap.');
        }

        if (! $registration->isActive() || $registration->status === Registration::STATUS_ATTENDED) {
            return redirect()
                ->route('registrations.ticket', $registration->code)
                ->with('error', 'Tiket ini sudah tidak aktif. Bukti pembayaran tidak dapat dikirim.');
        }

        $request->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'proof.required' => 'Pilih berkas bukti pembayaran terlebih dahulu.',
            'proof.image' => 'Bukti pembayaran harus berupa gambar JPG, PNG, atau WebP.',
            'proof.mimes' => 'Bukti pembayaran harus berupa gambar JPG, PNG, atau WebP.',
            'proof.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ]);

        try {
            $uploaded = $this->imageUploader->store($request->file('proof'), 'payment-proof');
        } catch (Throwable $exception) {
            Log::warning('Gagal mengunggah bukti pembayaran.', [
                'registration' => $registration->code,
                'error' => $exception->getMessage(),
            ]);

            return back()->withErrors(['proof' => 'Bukti pembayaran gagal diunggah. Silakan coba lagi.']);
        }

        $registration->update([
            'payment_proof_url' => $uploaded['url'],
            'payment_status' => Registration::PAYMENT_REVIEW,
            'payment_method' => in_array($registration->payment_method, ['qris', 'bank_transfer'], true)
                ? $registration->payment_method
                : 'bank_transfer',
        ]);

        return redirect()
            ->route('payment.show', $registration->code)
            ->with('success', 'Bukti pembayaran terkirim. Panitia akan memverifikasinya.');
    }

    public function payWithMidtrans(string $code): RedirectResponse
    {
        $registration = $this->findRegistration($code);

        if ($registration->isPaid()) {
            return redirect()->route('registrations.ticket', $registration->code);
        }

        if (! $registration->isActive() || $registration->status === Registration::STATUS_ATTENDED) {
            return redirect()
                ->route('registrations.ticket', $registration->code)
                ->with('error', 'Tiket ini sudah tidak aktif. Pembayaran tidak dapat dilanjutkan.');
        }

        if (! $this->payments->midtransEnabled()) {
            return redirect()
                ->route('payment.show', $registration->code)
                ->with('error', 'Pembayaran otomatis Midtrans belum dikonfigurasi.');
        }

        try {
            $redirectUrl = $this->payments->createSnapTransaction($registration);
        } catch (Throwable $exception) {
            Log::warning('Gagal membuat transaksi Midtrans.', [
                'registration' => $registration->code,
                'error' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('payment.show', $registration->code)
                ->with('error', 'Transaksi Midtrans gagal dibuat. Silakan coba lagi atau unggah bukti pembayaran.');
        }

        return redirect()->away($redirectUrl);
    }

    public function midtransWebhook(Request $request): JsonResponse
    {
        try {
            $this->payments->handleMidtransNotification($request->all());
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 403);
        } catch (ModelNotFoundException) {
            return response()->json(['message' => 'Pendaftaran tidak ditemukan.'], 404);
        }

        return response()->json(['status' => 'ok']);
    }

    private function findRegistration(string $code): Registration
    {
        return Registration::query()
            ->with('event')
            ->where('code', strtoupper(trim($code)))
            ->firstOrFail();
    }
}
