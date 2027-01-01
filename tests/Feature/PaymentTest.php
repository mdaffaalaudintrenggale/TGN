<?php

namespace Tests\Feature;

use App\Mail\TicketConfirmed;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $uploadedFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payment.midtrans.server_key' => null,
            'payment.midtrans.client_key' => null,
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->uploadedFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        $this->uploadedFiles = [];

        parent::tearDown();
    }

    private function trackUpload(?string $url): void
    {
        if ($url && str_starts_with($url, '/uploads/')) {
            $this->uploadedFiles[] = public_path(ltrim($url, '/'));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Raka Pratama',
            'email' => 'raka.pratama@example.com',
            'phone' => '+62 812-9876-5432',
            'gender' => 'Laki-laki',
            'birth_date' => '1995-05-12',
            'emergency_name' => 'Sari Pratama',
            'emergency_phone' => '0813 1111 2222',
            'jersey_size' => 'L',
            'category' => '10K',
            'notes' => 'Tidak ada catatan kesehatan.',
            'terms' => '1',
        ], $overrides);
    }

    private function openEvent(array $overrides = []): Event
    {
        return Event::factory()->create(array_merge([
            'title' => 'Gelombang Run 10K',
            'slug' => 'gelombang-run-10k',
            'categories' => ['5K', '10K'],
            'quota' => 20,
            'price' => 75000,
            'registration_open' => true,
            'status' => Event::STATUS_PUBLISHED,
            'starts_at' => now()->addDays(10),
            'pickup_location' => 'Sekretariat Gelombang Run, Jl. Dipatiukur',
            'pickup_info' => 'Ambil race pack H-2 hingga H-1 pukul 10.00–18.00 WIB.',
        ], $overrides));
    }

    private function configurePayment(array $overrides = []): void
    {
        $site = SiteSettings::all();
        $site['payment'] = array_merge([
            'qris_image_url' => '/images/seed/g02.jpg',
            'qris_merchant_name' => 'Gelombang Run Official',
            'bank_accounts' => [
                ['bank' => 'BCA', 'account_number' => '1234567890', 'account_name' => 'Gelombang Run'],
                ['bank' => 'Mandiri', 'account_number' => '9876543210', 'account_name' => 'Panitia Lari'],
            ],
            'instructions' => "1. Scan QRIS atau transfer bank.\n2. Unggah bukti pembayaran.",
        ], $overrides);

        SiteSettings::save($site);
    }

    public function test_registration_redirects_to_payment_page_showing_qris_and_bank_accounts(): void
    {
        $this->configurePayment();
        $event = $this->openEvent();

        $response = $this->post(route('registrations.store', $event->slug), $this->validPayload());
        $registration = Registration::query()->sole();

        $response->assertRedirect(route('payment.show', $registration->code));
        $this->assertSame(Registration::PAYMENT_UNPAID, $registration->payment_status);
        $this->assertNull($registration->participant_number);

        $this->get(route('payment.show', $registration->code))
            ->assertOk()
            ->assertSee('Selesaikan pembayaran')
            ->assertSee($event->title)
            ->assertSee($registration->code)
            ->assertSee('Scan QRIS')
            ->assertSee('/images/seed/g02.jpg')
            ->assertSee('Gelombang Run Official')
            ->assertSee('Transfer bank')
            ->assertSee('BCA')
            ->assertSee('1234567890')
            ->assertSee('Gelombang Run')
            ->assertSee('Mandiri')
            ->assertSee('9876543210')
            ->assertSee('Unggah bukti pembayaran')
            ->assertSee('Belum dibayar')
            ->assertDontSee('Bayar otomatis')
            ->assertDontSee('raka.pratama@example.com');
    }

    public function test_payment_page_accepts_case_insensitive_code_and_supports_midtrans_button_when_configured(): void
    {
        $this->configurePayment();
        config([
            'payment.midtrans.server_key' => 'test-server-key',
            'payment.midtrans.client_key' => 'test-client-key',
        ]);

        $registration = Registration::factory()->for($this->openEvent())->create(['code' => 'GR-ABC234']);

        $this->get('/pembayaran/gr-abc234')
            ->assertOk()
            ->assertSee('GR-ABC234')
            ->assertSee('Bayar otomatis');
    }

    public function test_payment_page_shows_fallbacks_when_qris_and_bank_accounts_are_empty(): void
    {
        $this->configurePayment([
            'qris_image_url' => null,
            'bank_accounts' => [],
        ]);
        $registration = Registration::factory()->for($this->openEvent())->create();

        $this->get(route('payment.show', $registration->code))
            ->assertOk()
            ->assertSee('Gambar QRIS belum diunggah panitia')
            ->assertSee('Rekening bank belum tersedia');
    }

    public function test_manual_proof_submission_then_admin_verification_assigns_number_and_emails_ticket(): void
    {
        Mail::fake();
        $this->configurePayment();
        $event = $this->openEvent();

        $this->post(route('registrations.store', $event->slug), $this->validPayload());
        $registration = Registration::query()->sole();

        $this->get(route('payment.show', $registration->code))
            ->assertOk()
            ->assertSee('Konfirmasi pembayaran')
            ->assertSee('Kirim bukti pembayaran');

        $this->post(route('payment.proof', $registration->code), [
            'proof' => $this->fakeImageUpload('bukti-transfer.jpg'),
        ])->assertRedirect(route('payment.show', $registration->code));

        $registration->refresh();
        $this->assertSame(Registration::PAYMENT_REVIEW, $registration->payment_status);
        $this->assertStringStartsWith('/uploads/payment-proof/', (string) $registration->payment_proof_url);
        $this->trackUpload($registration->payment_proof_url);
        $this->assertSame(Registration::STATUS_PENDING, $registration->status);
        $this->assertNull($registration->participant_number);

        $this->get(route('payment.show', $registration->code))
            ->assertOk()
            ->assertSee('Bukti pembayaran sedang diperiksa')
            ->assertSee('Menunggu verifikasi');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.registrations.index'))
            ->assertOk()
            ->assertSee('Menunggu verifikasi')
            ->assertSee('Lihat bukti bayar')
            ->assertSee('Verifikasi pembayaran');

        $this->actingAs($admin)
            ->from(route('admin.registrations.index'))
            ->post(route('admin.registrations.verify', $registration))
            ->assertRedirect(route('admin.registrations.index'))
            ->assertSessionHas('success');

        $registration->refresh();
        $this->assertSame(Registration::PAYMENT_PAID, $registration->payment_status);
        $this->assertSame(Registration::STATUS_CONFIRMED, $registration->status);
        $this->assertSame('bank_transfer', $registration->payment_method);
        $this->assertSame(1, $registration->participant_number);
        $this->assertSame('0001', $registration->participantNumberLabel());
        $this->assertNotNull($registration->paid_at);
        $this->assertNotNull($registration->ticket_email_sent_at);

        Mail::assertSent(TicketConfirmed::class, function (TicketConfirmed $mail) use ($registration): bool {
            return $mail->hasTo('raka.pratama@example.com')
                && $mail->registration->is($registration)
                && count($mail->attachments()) === 1;
        });
        Mail::assertSentCount(1);

        $this->get(route('registrations.ticket', $registration->code))
            ->assertOk()
            ->assertSee('0001')
            ->assertSee('Sekretariat Gelombang Run, Jl. Dipatiukur')
            ->assertSee('Ambil race pack H-2 hingga H-1')
            ->assertSee('<svg', false)
            ->assertDontSee('Lanjutkan pembayaran');

        $this->get(route('payment.show', $registration->code))
            ->assertOk()
            ->assertSee('Pembayaran sudah diterima');

        $this->actingAs($admin)
            ->post(route('admin.registrations.verify', $registration))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(1, $registration->fresh()->participant_number);
        Mail::assertSentCount(1);
    }

    public function test_verification_assigns_incrementing_numbers_per_event_and_is_idempotent(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $firstEvent = $this->openEvent(['slug' => 'event-satu']);
        $secondEvent = $this->openEvent(['slug' => 'event-dua']);

        $first = Registration::factory()->for($firstEvent)->create(['code' => 'GR-SATU22']);
        $second = Registration::factory()->for($firstEvent)->create(['code' => 'GR-SATU23']);
        $other = Registration::factory()->for($secondEvent)->create(['code' => 'GR-DUA223']);

        foreach ([$first, $second, $other] as $registration) {
            $this->actingAs($admin)
                ->post(route('admin.registrations.verify', $registration))
                ->assertRedirect();
        }

        $this->assertSame(1, $first->fresh()->participant_number);
        $this->assertSame(2, $second->fresh()->participant_number);
        $this->assertSame(1, $other->fresh()->participant_number);
        $this->assertSame('0002', $second->fresh()->participantNumberLabel());
        Mail::assertSentCount(3);

        $this->actingAs($admin)
            ->post(route('admin.registrations.verify', $first))
            ->assertRedirect();

        $this->assertSame(1, $first->fresh()->participant_number);
        Mail::assertSentCount(3);
    }

    public function test_admin_status_update_to_confirmed_confirms_payment_and_sends_ticket(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();
        $registration = Registration::factory()->for($this->openEvent())->create([
            'status' => Registration::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.registrations.index'))
            ->patch(route('admin.registrations.update', $registration), [
                'status' => Registration::STATUS_CONFIRMED,
            ])
            ->assertRedirect(route('admin.registrations.index'))
            ->assertSessionHas('success');

        $registration->refresh();
        $this->assertSame(Registration::STATUS_CONFIRMED, $registration->status);
        $this->assertSame(Registration::PAYMENT_PAID, $registration->payment_status);
        $this->assertSame(1, $registration->participant_number);
        $this->assertNotNull($registration->paid_at);
        $this->assertNotNull($registration->ticket_email_sent_at);
        Mail::assertSent(TicketConfirmed::class);
    }

    public function test_manual_proof_validation_rejects_missing_and_non_image_files(): void
    {
        $registration = Registration::factory()->for($this->openEvent())->create();

        $this->post(route('payment.proof', $registration->code), [])
            ->assertSessionHasErrors('proof');

        $this->post(route('payment.proof', $registration->code), [
            'proof' => UploadedFile::fake()->create('bukti.pdf', 120, 'application/pdf'),
        ])->assertSessionHasErrors('proof');

        $registration->refresh();
        $this->assertSame(Registration::PAYMENT_UNPAID, $registration->payment_status);
        $this->assertNull($registration->payment_proof_url);
    }

    public function test_free_event_auto_confirms_assigns_number_and_emails_ticket(): void
    {
        Mail::fake();
        $event = $this->openEvent([
            'slug' => 'fun-run-gratis',
            'title' => 'Fun Run Gratis',
            'price' => 0,
        ]);

        $response = $this->post(route('registrations.store', $event->slug), $this->validPayload([
            'category' => '5K',
        ]));

        $registration = Registration::query()->sole();

        $response->assertRedirect(route('registrations.ticket', $registration->code));
        $this->assertSame(Registration::STATUS_CONFIRMED, $registration->status);
        $this->assertSame(Registration::PAYMENT_PAID, $registration->payment_status);
        $this->assertSame('free', $registration->payment_method);
        $this->assertSame(1, $registration->participant_number);
        $this->assertNotNull($registration->paid_at);
        $this->assertNotNull($registration->ticket_email_sent_at);
        Mail::assertSent(TicketConfirmed::class);

        $this->get(route('registrations.ticket', $registration->code))
            ->assertOk()
            ->assertSee('0001')
            ->assertSee('Ambil race pack H-2 hingga H-1')
            ->assertSee('<svg', false)
            ->assertDontSee('Lanjutkan pembayaran');
    }

    public function test_midtrans_transaction_and_signed_webhook_confirm_payment_idempotently(): void
    {
        Mail::fake();
        $this->configurePayment();
        config([
            'payment.midtrans.server_key' => 'test-server-key',
            'payment.midtrans.client_key' => 'test-client-key',
            'payment.midtrans.snap_url' => 'https://app.sandbox.midtrans.com',
        ]);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-123',
            ], 201),
        ]);

        $event = $this->openEvent();
        $registration = Registration::factory()->for($event)->create([
            'code' => 'GR-MID234',
            'full_name' => 'Raka Pratama',
            'email' => 'raka.pratama@example.com',
            'phone' => '081298765432',
            'payment_status' => Registration::PAYMENT_UNPAID,
        ]);

        $this->post(route('payment.midtrans', $registration->code))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-123');

        Http::assertSent(function (HttpRequest $request) use ($registration): bool {
            $payload = $request->data();

            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-server-key:'))
                && $payload['transaction_details']['order_id'] === $registration->code
                && (int) $payload['transaction_details']['gross_amount'] === 75000
                && $payload['customer_details']['email'] === 'raka.pratama@example.com';
        });

        $registration->refresh();
        $this->assertSame('midtrans', $registration->payment_method);
        $this->assertSame('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-123', $registration->payment_url);
        $this->assertSame(Registration::PAYMENT_UNPAID, $registration->payment_status);

        $validPayload = [
            'transaction_id' => 'trx-settlement-123',
            'order_id' => $registration->code,
            'gross_amount' => '75000.00',
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ];
        $validPayload['signature_key'] = hash(
            'sha512',
            $validPayload['order_id'].$validPayload['status_code'].$validPayload['gross_amount'].'test-server-key'
        );

        $forged = $validPayload;
        $forged['signature_key'] = str_repeat('0', 128);

        $this->postJson(route('payment.midtrans.webhook'), $forged)
            ->assertStatus(403);

        $this->assertSame(Registration::PAYMENT_UNPAID, $registration->fresh()->payment_status);
        Mail::assertNotSent(TicketConfirmed::class);

        $this->postJson(route('payment.midtrans.webhook'), $validPayload)
            ->assertOk()
            ->assertJson(['status' => 'ok']);

        $registration->refresh();
        $this->assertSame(Registration::PAYMENT_PAID, $registration->payment_status);
        $this->assertSame(Registration::STATUS_CONFIRMED, $registration->status);
        $this->assertSame('midtrans', $registration->payment_method);
        $this->assertSame('trx-settlement-123', $registration->payment_reference);
        $this->assertSame(1, $registration->participant_number);
        $this->assertNotNull($registration->paid_at);
        $this->assertNotNull($registration->ticket_email_sent_at);
        Mail::assertSent(TicketConfirmed::class);
        Mail::assertSentCount(1);

        $this->postJson(route('payment.midtrans.webhook'), $validPayload)
            ->assertOk()
            ->assertJson(['status' => 'ok']);

        $this->assertSame(1, $registration->fresh()->participant_number);
        Mail::assertSentCount(1);
    }

    public function test_midtrans_webhook_marks_challenge_as_review_and_failure_as_failed(): void
    {
        Mail::fake();
        config(['payment.midtrans.server_key' => 'test-server-key']);

        $event = $this->openEvent();
        $challenged = Registration::factory()->for($event)->create(['code' => 'GR-CHAL23']);
        $failed = Registration::factory()->for($event)->create(['code' => 'GR-FAIL23']);

        $sign = fn (string $orderId, string $statusCode, string $grossAmount): string => hash(
            'sha512',
            $orderId.$statusCode.$grossAmount.'test-server-key'
        );

        $this->postJson(route('payment.midtrans.webhook'), [
            'transaction_id' => 'trx-challenge',
            'order_id' => 'GR-CHAL23',
            'gross_amount' => '75000.00',
            'status_code' => '201',
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
            'signature_key' => $sign('GR-CHAL23', '201', '75000.00'),
        ])->assertOk();

        $challenged->refresh();
        $this->assertSame(Registration::PAYMENT_REVIEW, $challenged->payment_status);
        $this->assertSame(Registration::STATUS_PENDING, $challenged->status);
        $this->assertNull($challenged->participant_number);

        $this->postJson(route('payment.midtrans.webhook'), [
            'transaction_id' => 'trx-expire',
            'order_id' => 'GR-FAIL23',
            'gross_amount' => '75000.00',
            'status_code' => '407',
            'transaction_status' => 'expire',
            'signature_key' => $sign('GR-FAIL23', '407', '75000.00'),
        ])->assertOk();

        $failed->refresh();
        $this->assertSame(Registration::PAYMENT_FAILED, $failed->payment_status);
        $this->assertNull($failed->participant_number);
        Mail::assertNotSent(TicketConfirmed::class);
    }

    public function test_midtrans_webhook_returns_not_found_for_unknown_registration(): void
    {
        config(['payment.midtrans.server_key' => 'test-server-key']);

        $grossAmount = '75000.00';
        $signature = hash('sha512', 'GR-NOPE23'.'200'.$grossAmount.'test-server-key');

        $this->postJson(route('payment.midtrans.webhook'), [
            'order_id' => 'GR-NOPE23',
            'gross_amount' => $grossAmount,
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'signature_key' => $signature,
        ])->assertNotFound();
    }

    public function test_midtrans_payment_endpoint_reports_when_gateway_is_not_configured_or_fails(): void
    {
        $registration = Registration::factory()->for($this->openEvent())->create();

        $this->post(route('payment.midtrans', $registration->code))
            ->assertRedirect(route('payment.show', $registration->code))
            ->assertSessionHas('error');

        config([
            'payment.midtrans.server_key' => 'test-server-key',
            'payment.midtrans.client_key' => 'test-client-key',
        ]);
        Http::fake([
            '*/snap/v1/transactions' => Http::response(['error_messages' => ['invalid']], 401),
        ]);

        $this->post(route('payment.midtrans', $registration->code))
            ->assertRedirect(route('payment.show', $registration->code))
            ->assertSessionHas('error');

        $this->assertNull($registration->fresh()->payment_url);
    }

    public function test_ticket_confirmation_email_renders_number_qr_and_pickup_info(): void
    {
        $registration = Registration::factory()->for($this->openEvent())->confirmed()->create([
            'code' => 'GR-MAIL23',
            'full_name' => 'Raka Pratama',
            'email' => 'raka.pratama@example.com',
            'participant_number' => 7,
            'paid_at' => now(),
        ]);

        $mailable = new TicketConfirmed($registration->fresh('event'));

        $this->assertSame('Tiket Gelombang Run 10K Anda sudah aktif', $mailable->envelope()->subject);

        $html = $mailable->render();

        $this->assertStringContainsString('0007', $html);
        $this->assertStringContainsString('GR-MAIL23', $html);
        $this->assertStringContainsString('Sekretariat Gelombang Run, Jl. Dipatiukur', $html);
        $this->assertStringContainsString('Ambil race pack H-2 hingga H-1', $html);
        $this->assertStringContainsString(route('registrations.ticket', 'GR-MAIL23'), $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString('Halo Raka Pratama,', $html);

        $attachments = $mailable->attachments();
        $this->assertCount(1, $attachments);
        $this->assertSame('tiket-GR-MAIL23.png', $attachments[0]->as);
        $this->assertSame('image/png', $attachments[0]->mime);
    }

    public function test_admin_can_update_payment_settings_with_qris_upload_and_bank_accounts(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.payments.edit'))
            ->assertOk()
            ->assertSee('Pengaturan pembayaran')
            ->assertSee('Unggah gambar QRIS');

        $this->actingAs($admin)
            ->put(route('admin.payments.update'), [
                'qris_image' => $this->fakeImageUpload('qris.jpg'),
                'qris_merchant_name' => 'Gelombang Run Official',
                'instructions' => "Langkah satu.\nLangkah dua.",
                'bank_name' => ['BCA', 'Mandiri', ''],
                'bank_number' => ['1234567890', '9876543210', '999'],
                'bank_holder' => ['Gelombang Run', 'Panitia Lari', ''],
            ])
            ->assertRedirect(route('admin.payments.edit'))
            ->assertSessionHas('success');

        $payment = SiteSettings::all()['payment'];
        $this->assertStringStartsWith('/uploads/payment/', (string) $payment['qris_image_url']);
        $this->trackUpload($payment['qris_image_url']);
        $this->assertSame('Gelombang Run Official', $payment['qris_merchant_name']);
        $this->assertSame("Langkah satu.\nLangkah dua.", $payment['instructions']);
        $this->assertSame([
            ['bank' => 'BCA', 'account_number' => '1234567890', 'account_name' => 'Gelombang Run'],
            ['bank' => 'Mandiri', 'account_number' => '9876543210', 'account_name' => 'Panitia Lari'],
        ], $payment['bank_accounts']);

        $registration = Registration::factory()->for($this->openEvent())->create();

        $this->get(route('payment.show', $registration->code))
            ->assertOk()
            ->assertSee($payment['qris_image_url'])
            ->assertSee('Gelombang Run Official')
            ->assertSee('1234567890')
            ->assertSee('Langkah satu.')
            ->assertSee('Langkah dua.');
    }

    public function test_admin_payment_update_removes_qris_when_requested_and_ignores_incomplete_bank_rows(): void
    {
        $this->configurePayment();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.payments.update'), [
                'remove_qris' => '1',
                'qris_merchant_name' => '',
                'instructions' => '',
                'bank_name' => ['BCA', ''],
                'bank_number' => ['', ''],
                'bank_holder' => ['Gelombang Run', ''],
            ])
            ->assertRedirect(route('admin.payments.edit'));

        $payment = SiteSettings::all()['payment'];
        $this->assertNull($payment['qris_image_url']);
        $this->assertSame([], $payment['bank_accounts']);
        $this->assertSame('', $payment['instructions']);
    }
}
