<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminMemberTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_member_list_with_counts_and_search(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Pengelola Utama',
            'email' => 'pengelola@example.com',
        ]);
        $linked = User::factory()->create([
            'name' => 'Raka Pratama',
            'email' => 'raka@example.com',
            'phone' => '081234567890',
            'city' => 'Bandung',
        ]);
        $linked->forceFill(['created_at' => now()->startOfMonth()])->save();

        $withCancelled = User::factory()->create([
            'name' => 'Sinta Lari',
            'email' => 'sinta@example.com',
            'phone' => null,
            'city' => 'Jakarta',
        ]);
        $withCancelled->forceFill(['created_at' => now()->subMonths(2)])->save();

        User::factory()->create([
            'name' => 'Bima Baru',
            'email' => 'bima@example.com',
            'phone' => '081399998888',
            'city' => 'Cimahi',
        ]);

        $event = Event::factory()->create();
        Registration::factory()->for($event)->confirmed()->create(['user_id' => $linked->id]);
        Registration::factory()->for($event)->cancelled()->create(['user_id' => $withCancelled->id]);
        Registration::factory()->for($event)->create(['email' => 'tamu@example.com']);

        $this->actingAs($admin)
            ->get(route('admin.members.index'))
            ->assertOk()
            ->assertSee('Anggota komunitas')
            ->assertSee('Raka Pratama')
            ->assertSee('raka@example.com')
            ->assertSee('081234567890')
            ->assertSee('Bandung')
            ->assertSee('Sinta Lari')
            ->assertSee('Bima Baru')
            ->assertSee('3 anggota cocok')
            ->assertSee('Punya tiket <strong>2</strong>', false)
            ->assertSee('Baru bulan ini <strong>2</strong>', false)
            ->assertSee('1 tertaut')
            ->assertDontSee('pengelola@example.com')
            ->assertDontSee('tamu@example.com');

        $this->actingAs($admin)
            ->get(route('admin.members.index', ['q' => 'Cimahi']))
            ->assertOk()
            ->assertSee('Bima Baru')
            ->assertDontSee('Raka Pratama')
            ->assertDontSee('Sinta Lari')
            ->assertSee('1 anggota cocok');

        $this->actingAs($admin)
            ->get(route('admin.members.index', ['q' => '081234567890']))
            ->assertOk()
            ->assertSee('Raka Pratama')
            ->assertDontSee('Bima Baru');

        $this->actingAs($admin)
            ->get(route('admin.members.index', ['q' => 'tidak-ada-yang-cocok']))
            ->assertOk()
            ->assertSee('Belum ada anggota yang cocok')
            ->assertSee('0 anggota cocok');
    }

    public function test_admin_nav_links_to_members_and_access_is_protected(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();

        $this->get(route('admin.members.index'))->assertRedirect(route('login'));

        $this->actingAs($member)->get(route('admin.members.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.members.index'), false)
            ->assertSee('Anggota');
    }

    public function test_admin_can_create_a_member_with_validated_fields(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.members.create'))
            ->assertOk()
            ->assertSee('Tambah anggota')
            ->assertSee('name="password_confirmation"', false);

        $this->actingAs($admin)
            ->post(route('admin.members.store'), [
                'name' => '  Dewi Lari  ',
                'email' => '  DEWI@Example.com ',
                'phone' => '+62 812-3456-7890',
                'city' => '  Bandung  ',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect(route('admin.members.index'))
            ->assertSessionHas('success');

        $member = User::query()->where('email', 'dewi@example.com')->sole();

        $this->assertSame('Dewi Lari', $member->name);
        $this->assertSame('081234567890', $member->phone);
        $this->assertSame('Bandung', $member->city);
        $this->assertFalse($member->is_admin);
        $this->assertTrue(Hash::check('rahasia123', $member->password));

        $this->actingAs($admin)
            ->get(route('admin.members.index'))
            ->assertOk()
            ->assertSee('Dewi Lari')
            ->assertSee('dewi@example.com')
            ->assertSee('1 anggota cocok');
    }

    public function test_admin_member_create_validation_rejects_bad_input(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['email' => 'dipakai@example.com']);

        $this->actingAs($admin)
            ->from(route('admin.members.create'))
            ->post(route('admin.members.store'), [
                'name' => 'Al',
                'email' => 'dipakai@example.com',
                'phone' => '12345',
                'city' => str_repeat('a', 61),
                'password' => 'pendek',
                'password_confirmation' => 'beda',
            ])
            ->assertRedirect(route('admin.members.create'))
            ->assertSessionHasErrors(['name', 'email', 'phone', 'city', 'password']);

        $this->assertDatabaseMissing('users', ['name' => 'Al']);
    }

    public function test_admin_can_update_a_member_and_keep_password_when_left_blank(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'lama@example.com',
            'password' => 'sandi-lama',
        ]);
        $oldHash = $member->password;

        $this->actingAs($admin)
            ->get(route('admin.members.edit', $member))
            ->assertOk()
            ->assertSee('Ubah anggota')
            ->assertSee('Nama Lama')
            ->assertSee('lama@example.com');

        $this->actingAs($admin)
            ->put(route('admin.members.update', $member), [
                'name' => 'Nama Baru',
                'email' => 'lama@example.com',
                'phone' => '6281234567890',
                'city' => '',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.members.index'))
            ->assertSessionHas('success');

        $member->refresh();

        $this->assertSame('Nama Baru', $member->name);
        $this->assertSame('lama@example.com', $member->email);
        $this->assertSame('081234567890', $member->phone);
        $this->assertNull($member->city);
        $this->assertSame($oldHash, $member->password);
        $this->assertTrue(Hash::check('sandi-lama', $member->password));

        $this->actingAs($admin)
            ->put(route('admin.members.update', $member), [
                'name' => 'Nama Baru',
                'email' => 'baru@example.com',
                'password' => 'sandi-baru-123',
                'password_confirmation' => 'sandi-baru-123',
            ])
            ->assertRedirect(route('admin.members.index'));

        $member->refresh();

        $this->assertSame('baru@example.com', $member->email);
        $this->assertTrue(Hash::check('sandi-baru-123', $member->password));
    }

    public function test_admin_can_delete_a_member_and_registrations_are_detached(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create(['name' => 'Akan Dihapus']);
        $registration = Registration::factory()->for(Event::factory()->create())->confirmed()->create([
            'user_id' => $member->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.members.destroy', $member))
            ->assertRedirect(route('admin.members.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($member);
        $this->assertModelExists($registration);
        $this->assertNull($registration->fresh()->user_id);

        $this->actingAs($admin)
            ->get(route('admin.members.index'))
            ->assertOk()
            ->assertDontSee($member->email)
            ->assertSee('0 anggota cocok');
    }

    public function test_member_crud_only_allows_admins_and_never_touches_admin_accounts(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Pengelola Utama']);
        $regular = User::factory()->create();
        $target = User::factory()->create(['name' => 'Anggota Biasa']);

        $this->get(route('admin.members.create'))->assertRedirect(route('login'));

        $this->actingAs($regular)->get(route('admin.members.create'))->assertForbidden();
        $this->actingAs($regular)->post(route('admin.members.store'), [])->assertForbidden();
        $this->actingAs($regular)->get(route('admin.members.edit', $target))->assertForbidden();
        $this->actingAs($regular)->put(route('admin.members.update', $target), [])->assertForbidden();
        $this->actingAs($regular)->delete(route('admin.members.destroy', $target))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.members.edit', $admin))->assertNotFound();
        $this->actingAs($admin)->put(route('admin.members.update', $admin), [
            'name' => 'Coba Ubah Admin',
            'email' => $admin->email,
        ])->assertNotFound();
        $this->actingAs($admin)->delete(route('admin.members.destroy', $admin))->assertNotFound();

        $this->assertModelExists($admin);
        $this->assertSame('Pengelola Utama', $admin->fresh()->name);
        $this->assertModelExists($target);
    }
}
