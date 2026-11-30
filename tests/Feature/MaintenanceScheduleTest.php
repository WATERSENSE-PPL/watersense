<?php

namespace Tests\Feature;

use App\Enums\InstallationPoint;
use App\Enums\Role;
use App\Models\Business;
use App\Models\Maintenance;
use App\Models\Tank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_teknisi_operasional_dapat_menjadwalkan_pembersihan_siklus_bak(): void
    {
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $tank = $this->bakUntuk(Business::factory()->create(), 'Bak Pengolahan');
        $scheduledAt = now()->addWeek()->startOfHour();

        $this->actingAs($teknisi)
            ->post(route('teknisi.jadwal-pembersihan.store'), [
                'business_id' => $tank->business_id,
                'tank_id' => $tank->id,
                'scheduled_at' => $scheduledAt->format('Y-m-d\TH:i'),
                'cycle_days' => 30,
            ])
            ->assertRedirect(route('teknisi.jadwal-pembersihan.index'))
            ->assertSessionHas('status');

        $maintenance = Maintenance::firstOrFail();
        $this->assertSame($tank->id, $maintenance->tank_id);
        $this->assertSame('cleaning', $maintenance->type);
        $this->assertSame('Pembersihan siklus: Bak Pengolahan', $maintenance->title);
        $this->assertSame(30, $maintenance->cycle_days);
        $this->assertSame($teknisi->id, $maintenance->created_by);
        $this->assertSame('scheduled', $maintenance->status);
    }

    public function test_jadwal_membutuhkan_bak_tanggal_mendatang_dan_siklus_valid(): void
    {
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();

        $this->actingAs($teknisi)
            ->from(route('teknisi.jadwal-pembersihan.index'))
            ->post(route('teknisi.jadwal-pembersihan.store'), [
                'business_id' => $business->id,
                'tank_id' => 99999,
                'scheduled_at' => now()->subDay()->format('Y-m-d\TH:i'),
                'cycle_days' => 0,
            ])
            ->assertRedirect(route('teknisi.jadwal-pembersihan.index'))
            ->assertSessionHasErrors(['tank_id', 'scheduled_at', 'cycle_days']);

        $this->assertDatabaseCount('maintenances', 0);
    }

    public function test_form_jadwal_menghubungkan_dropdown_bak_dengan_perusahaan(): void
    {
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();
        $otherBusiness = Business::factory()->create();
        $tank = $this->bakUntuk($business, 'Bak Usaha A');
        $otherTank = $this->bakUntuk($otherBusiness, 'Bak Usaha B');

        $this->actingAs($teknisi)
            ->get(route('teknisi.jadwal-pembersihan.index'))
            ->assertOk()
            ->assertSee('data-dependent-select="tank_id"', false)
            ->assertSee('data-depends-on="'.$tank->business_id.'"', false)
            ->assertSee('data-depends-on="'.$otherTank->business_id.'"', false);
    }

    public function test_jadwal_menolak_bak_dari_perusahaan_yang_berbeda(): void
    {
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();
        $otherBusiness = Business::factory()->create();
        $otherTank = $this->bakUntuk($otherBusiness, 'Bak Usaha Lain');

        $this->actingAs($teknisi)
            ->from(route('teknisi.jadwal-pembersihan.index'))
            ->post(route('teknisi.jadwal-pembersihan.store'), [
                'business_id' => $business->id,
                'tank_id' => $otherTank->id,
                'scheduled_at' => now()->addWeek()->format('Y-m-d\TH:i'),
                'cycle_days' => 30,
            ])
            ->assertRedirect(route('teknisi.jadwal-pembersihan.index'))
            ->assertSessionHasErrors('tank_id');

        $this->assertDatabaseCount('maintenances', 0);
    }

    public function test_pelaku_usaha_hanya_melihat_jadwal_bak_milik_usahanya(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $otherOwner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);

        $ownedTank = $this->bakUntuk(
            Business::factory()->create(['owner_id' => $owner->id, 'name' => 'Usaha Saya']),
            'Bak Saya',
        );
        $otherTank = $this->bakUntuk(
            Business::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Usaha Lain']),
            'Bak Lain',
        );

        $this->jadwal($ownedTank, $teknisi);
        $this->jadwal($otherTank, $teknisi);

        $this->actingAs($owner)
            ->get(route('usaha.jadwal-pembersihan.index'))
            ->assertOk()
            ->assertSee('Usaha Saya')
            ->assertSee('Bak Saya')
            ->assertDontSee('Usaha Lain')
            ->assertDontSee('Bak Lain');
    }

    public function test_pelaku_usaha_tidak_dapat_membuat_jadwal(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $tank = $this->bakUntuk(Business::factory()->create(['owner_id' => $owner->id]));

        $this->actingAs($owner)
            ->post(route('teknisi.jadwal-pembersihan.store'), [
                'business_id' => $tank->business_id,
                'tank_id' => $tank->id,
                'scheduled_at' => now()->addWeek()->format('Y-m-d\TH:i'),
                'cycle_days' => 30,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('maintenances', 0);
    }

    public function test_dashboard_teknisi_operasional_menautkan_ke_jadwal_pembersihan(): void
    {
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);

        $this->actingAs($teknisi)
            ->get(route('teknisi.dashboard'))
            ->assertOk()
            ->assertSee('Jadwal Pembersihan Bak')
            ->assertSee(route('teknisi.jadwal-pembersihan.index'));
    }

    public function test_dashboard_pelaku_usaha_menautkan_ke_jadwal_pembersihan(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        Business::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($owner)
            ->get(route('usaha.dashboard'))
            ->assertOk()
            ->assertSee('Jadwal pembersihan bak')
            ->assertSee(route('usaha.jadwal-pembersihan.index'));
    }

    private function bakUntuk(Business $business, string $name = 'Bak Inlet'): Tank
    {
        return Tank::create([
            'business_id' => $business->id,
            'name' => $name,
            'type' => InstallationPoint::Inlet,
            'sequence' => 1,
        ]);
    }

    private function jadwal(Tank $tank, User $creator): Maintenance
    {
        return $tank->maintenances()->create([
            'type' => 'cleaning',
            'title' => 'Pembersihan '.$tank->name,
            'scheduled_at' => now()->addWeek(),
            'cycle_days' => 30,
            'created_by' => $creator->id,
        ]);
    }
}
