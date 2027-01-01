<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_registration_index_lists_and_filters_registrations(): void
    {
        $firstEvent = Event::factory()->create(['title' => 'Gelombang Run 10K']);
        $secondEvent = Event::factory()->create(['title' => 'Trail Ceria Dago']);

        $pending = Registration::factory()->for($firstEvent)->create([
            'full_name' => 'Raka Pratama',
            'email' => 'raka@example.com',
            'code' => 'GR-RAKA23',
            'status' => Registration::STATUS_PENDING,
        ]);
        $confirmed = Registration::factory()->for($secondEvent)->confirmed()->create([
            'full_name' => 'Sinta Lestari',
            'email' => 'sinta@example.com',
            'code' => 'GR-SINTA2',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.registrations.index'))
            ->assertOk()
            ->assertSee($pending->full_name)
            ->assertSee($confirmed->full_name)
            ->assertSee('2 pendaftar cocok');

        $this->actingAs($this->admin)
            ->get(route('admin.registrations.index', ['status' => Registration::STATUS_CONFIRMED]))
            ->assertOk()
            ->assertSee($confirmed->full_name)
            ->assertDontSee($pending->full_name);

        $this->actingAs($this->admin)
            ->get(route('admin.registrations.index', ['event_id' => $firstEvent->id]))
            ->assertOk()
            ->assertSee($pending->full_name)
            ->assertDontSee($confirmed->full_name);

        $this->actingAs($this->admin)
            ->get(route('admin.registrations.index', ['q' => 'raka@']))
            ->assertOk()
            ->assertSee($pending->full_name)
            ->assertDontSee($confirmed->full_name);

        $this->actingAs($this->admin)
            ->get(route('admin.registrations.index', ['q' => 'GR-SINTA2']))
            ->assertOk()
            ->assertSee($confirmed->full_name)
            ->assertDontSee($pending->full_name);

        $this->actingAs($this->admin)
            ->get(route('admin.registrations.index', ['status' => 'tidak-dikenal', 'event_id' => 'abc']))
            ->assertOk()
            ->assertSee($pending->full_name)
            ->assertSee($confirmed->full_name);
    }

    public function test_admin_can_update_registration_status(): void
    {
        $registration = Registration::factory()->create(['status' => Registration::STATUS_PENDING]);

        $this->actingAs($this->admin)
            ->from(route('admin.registrations.index'))
            ->patch(route('admin.registrations.update', $registration), [
                'status' => Registration::STATUS_CONFIRMED,
            ])
            ->assertRedirect(route('admin.registrations.index'))
            ->assertSessionHas('success');

        $this->assertSame(Registration::STATUS_CONFIRMED, $registration->refresh()->status);
    }

    public function test_registration_status_update_rejects_unknown_status(): void
    {
        $registration = Registration::factory()->create(['status' => Registration::STATUS_PENDING]);

        $this->actingAs($this->admin)
            ->from(route('admin.registrations.index'))
            ->patch(route('admin.registrations.update', $registration), [
                'status' => 'status-aneh',
            ])
            ->assertRedirect(route('admin.registrations.index'))
            ->assertSessionHasErrors('status');

        $this->assertSame(Registration::STATUS_PENDING, $registration->refresh()->status);
    }

    public function test_admin_can_cancel_tickets_by_id_and_by_ip_with_reason(): void
    {
        $event = Event::factory()->create(['title' => 'Event Pembatalan']);
        $byId = Registration::factory()->for($event)->create([
            'code' => 'GR-CANCEL',
            'full_name' => 'Peserta ID',
            'ip_address' => '198.51.100.7',
        ]);
        $sameIpPending = Registration::factory()->for($event)->create([
            'code' => 'GR-IP0001',
            'full_name' => 'Peserta IP Satu',
            'ip_address' => '203.0.113.9',
        ]);
        $sameIpConfirmed = Registration::factory()->for($event)->confirmed()->create([
            'code' => 'GR-IP0002',
            'full_name' => 'Peserta IP Dua',
            'ip_address' => '203.0.113.9',
        ]);
        $sameIpAttended = Registration::factory()->for($event)->attended()->create([
            'code' => 'GR-IP0003',
            'full_name' => 'Peserta Hadir',
            'ip_address' => '203.0.113.9',
        ]);
        $otherIp = Registration::factory()->for($event)->create([
            'code' => 'GR-OTHER1',
            'full_name' => 'Peserta Lain',
            'ip_address' => '192.0.2.4',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.cancellations.index'))
            ->assertOk()
            ->assertSee('Pembatalan tiket')
            ->assertSee('Batalkan tiket')
            ->assertSee('name="_token"', false);

        $this->actingAs($this->admin)
            ->from(route('admin.cancellations.index'))
            ->post(route('admin.cancellations.cancel'), [
                'mode' => 'id',
                'identifier' => (string) $byId->id,
                'reason' => 'Duplikat pendaftaran',
            ])
            ->assertRedirect(route('admin.cancellations.index'))
            ->assertSessionHas('success');

        $byId->refresh();
        $this->assertSame(Registration::STATUS_CANCELLED, $byId->status);
        $this->assertNotNull($byId->cancelled_at);
        $this->assertSame('Duplikat pendaftaran', $byId->cancellation_reason);

        $this->actingAs($this->admin)
            ->from(route('admin.cancellations.index'))
            ->post(route('admin.cancellations.cancel'), [
                'mode' => 'ip',
                'identifier' => '203.0.113.9',
                'reason' => 'Penyalahgunaan IP',
            ])
            ->assertRedirect(route('admin.cancellations.index'))
            ->assertSessionHas('success');

        $this->assertSame(Registration::STATUS_CANCELLED, $sameIpPending->refresh()->status);
        $this->assertSame(Registration::STATUS_CANCELLED, $sameIpConfirmed->refresh()->status);
        $this->assertSame(Registration::STATUS_ATTENDED, $sameIpAttended->refresh()->status);
        $this->assertNotSame(Registration::STATUS_CANCELLED, $otherIp->refresh()->status);
        $this->assertSame('Penyalahgunaan IP', $sameIpPending->cancellation_reason);

        $this->actingAs($this->admin)
            ->get(route('admin.cancellations.index', ['q' => 'GR-IP0001']))
            ->assertOk()
            ->assertSee('Peserta IP Satu')
            ->assertSee('203.0.113.9');

        $this->actingAs($this->admin)
            ->from(route('admin.cancellations.index'))
            ->post(route('admin.cancellations.cancel'), [
                'mode' => 'ip',
                'identifier' => 'bukan-ip',
            ])
            ->assertRedirect(route('admin.cancellations.index'))
            ->assertSessionHasErrors('identifier');

        $this->actingAs($this->admin)
            ->from(route('admin.cancellations.index'))
            ->post(route('admin.cancellations.cancel'), [
                'mode' => 'id',
                'identifier' => '999999',
            ])
            ->assertRedirect(route('admin.cancellations.index'))
            ->assertSessionHasErrors('identifier');
    }

    public function test_admin_can_delete_a_registration(): void
    {
        $registration = Registration::factory()->create(['full_name' => 'Peserta Dihapus']);

        $this->actingAs($this->admin)
            ->from(route('admin.registrations.index'))
            ->delete(route('admin.registrations.destroy', $registration))
            ->assertRedirect(route('admin.registrations.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($registration);
    }

    public function test_csv_export_respects_filters_and_neutralizes_formula_cells(): void
    {
        $event = Event::factory()->create(['title' => 'Event Ekspor']);
        $otherEvent = Event::factory()->create(['title' => 'Event Lain']);

        Registration::factory()->for($event)->create([
            'full_name' => '=SUM(A1:A2)',
            'email' => '@bahaya.example.com',
            'phone' => '+6281234567890',
            'code' => 'GR-EKSPOR',
            'status' => Registration::STATUS_CONFIRMED,
            'notes' => '-10+20',
        ]);
        Registration::factory()->for($otherEvent)->create([
            'full_name' => 'Tidak Ikut Ekspor',
            'code' => 'GR-LAIN22',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.registrations.export', ['event_id' => $event->id]));

        $response->assertOk();
        $response->assertDownload();

        $content = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Kode tiket', $content);
        $this->assertStringContainsString('GR-EKSPOR', $content);
        $this->assertStringContainsString("'=SUM(A1:A2)", $content);
        $this->assertStringContainsString("'@bahaya.example.com", $content);
        $this->assertStringContainsString("'+6281234567890", $content);
        $this->assertStringContainsString("'-10+20", $content);
        $this->assertStringNotContainsString('Tidak Ikut Ekspor', $content);
        $this->assertStringContainsString('Terkonfirmasi', $content);
    }
}
