<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePaymentRequest;
use App\Support\FileCleanup;
use App\Support\ImageUploader;
use App\Support\SiteSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly ImageUploader $imageUploader,
        private readonly FileCleanup $fileCleanup,
    ) {}

    public function edit(): View
    {
        $content = SiteSettings::all();

        return view('admin.payments.edit', [
            'payment' => array_merge(SiteSettings::paymentDefaults(), $content['payment'] ?? []),
        ]);
    }

    public function update(UpdatePaymentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $content = SiteSettings::all();
        $defaults = SiteSettings::paymentDefaults();
        $payment = array_merge($defaults, $content['payment'] ?? []);

        $qrisUrl = $payment['qris_image_url'] ?? null;
        $oldQris = $qrisUrl;

        if ($request->boolean('remove_qris')) {
            $qrisUrl = null;
        }

        if ($request->hasFile('qris_image')) {
            $qrisUrl = $this->imageUploader->store($request->file('qris_image'), 'payment')['url'];
        }

        if ($oldQris !== $qrisUrl && ($request->hasFile('qris_image') || $request->boolean('remove_qris'))) {
            $this->fileCleanup->scheduleImage($oldQris);
        }

        $bankAccounts = [];
        $bankNames = $validated['bank_name'] ?? [];
        $bankNumbers = $validated['bank_number'] ?? [];
        $bankHolders = $validated['bank_holder'] ?? [];

        foreach ($bankNumbers as $index => $number) {
            $number = trim((string) $number);
            $bank = trim((string) ($bankNames[$index] ?? ''));
            $holder = trim((string) ($bankHolders[$index] ?? ''));

            if ($number !== '' && $bank !== '' && $holder !== '') {
                $bankAccounts[] = [
                    'bank' => $bank,
                    'account_number' => $number,
                    'account_name' => $holder,
                ];
            }
        }

        $content['payment'] = [
            'qris_image_url' => $qrisUrl,
            'qris_merchant_name' => trim((string) ($validated['qris_merchant_name'] ?? '')),
            'bank_accounts' => $bankAccounts,
            'instructions' => trim((string) ($validated['instructions'] ?? '')),
        ];

        SiteSettings::save($content);

        return redirect()
            ->route('admin.payments.edit')
            ->with('success', 'Pengaturan pembayaran berhasil disimpan.');
    }
}
