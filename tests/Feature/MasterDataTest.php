<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Area;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    private function teknisi(): User
    {
        return User::factory()->create(['role' => Role::TeknisiOperasional]);
    }

    public function test_teknisi_membuat_kawasan_dan_menautkan_pengawas(): void
    {
        $teknisi = $this->teknisi();
        $pengawas = User::factory()->create(['role' => Role::PengawasKawasan]);

        $this->actingAs($teknisi)
            ->post(route('teknisi.master.areas.store'), [
                'name' => 'Kawasan Utara',
                'supervisor_ids' => [$pengawas->id],
            ])
            ->assertRedirect(route('teknisi.master.areas.index'));

        $area = Area::query()->where('name', 'Kawasan Utara')->firstOrFail();
        $this->assertDatabaseHas('area_user', [
            'area_id' => $area->id,
            'user_id' => $pengawas->id,
        ]);
    }

    public function test_teknisi_membuat_usaha_dengan_kawasan_dan_pemilik_terdaftar(): void
    {
        $teknisi = $this->teknisi();
        $area = Area::query()->create(['name' => 'Kawasan Selatan']);
        $pemilik = User::factory()->create(['role' => Role::PelakuUsaha]);

        $this->actingAs($teknisi)
            ->post(route('teknisi.master.businesses.store'), [
                'name' => 'Warung Terpadu',
                'area_id' => $area->id,
                'owner_id' => $pemilik->id,
                'address' => 'Jalan Merdeka',
            ])
            ->assertRedirect(route('teknisi.master.businesses.index'));

        $this->assertDatabaseHas('businesses', [
            'name' => 'Warung Terpadu',
            'area_id' => $area->id,
            'owner_id' => $pemilik->id,
            'address' => 'Jalan Merdeka',
        ]);
    }

    public function test_teknisi_tidak_dapat_menautkan_usaha_ke_akun_bukan_pelaku_usaha(): void
    {
        $teknisi = $this->teknisi();
        $area = Area::query()->create(['name' => 'Kawasan Barat']);
        $akunTeknisi = $this->teknisi();

        $this->actingAs($teknisi)
            ->from(route('teknisi.master.businesses.create'))
            ->post(route('teknisi.master.businesses.store'), [
                'name' => 'Usaha Tidak Valid',
                'area_id' => $area->id,
                'owner_id' => $akunTeknisi->id,
            ])
            ->assertRedirect(route('teknisi.master.businesses.create'))
            ->assertSessionHasErrors('owner_id');

        $this->assertDatabaseMissing('businesses', ['name' => 'Usaha Tidak Valid']);
    }

    public function test_master_data_hanya_dapat_dikelola_teknisi_operasional(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::PelakuUsaha]))
            ->get(route('teknisi.master.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => Role::PengawasKawasan]))
            ->post(route('teknisi.master.areas.store'), ['name' => 'Tidak Diizinkan'])
            ->assertForbidden();
    }

    public function test_usaha_wajib_memiliki_kawasan_dan_pemilik(): void
    {
        $this->actingAs($this->teknisi())
            ->from(route('teknisi.master.businesses.create'))
            ->post(route('teknisi.master.businesses.store'), ['name' => 'Belum Lengkap'])
            ->assertRedirect(route('teknisi.master.businesses.create'))
            ->assertSessionHasErrors(['area_id', 'owner_id']);
    }

    public function test_teknisi_dapat_membuka_form_master_kawasan_dan_usaha(): void
    {
        $teknisi = $this->teknisi();
        $area = Area::query()->create(['name' => 'Kawasan Form']);
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create([
            'area_id' => $area->id,
            'owner_id' => $owner->id,
        ]);

        $this->actingAs($teknisi)
            ->get(route('teknisi.master.index'))
            ->assertOk()
            ->assertSee('Master Data');
        $this->get(route('teknisi.master.areas.create'))->assertOk();
        $this->get(route('teknisi.master.areas.edit', $area))->assertOk();
        $this->get(route('teknisi.master.businesses.create'))->assertOk();
        $this->get(route('teknisi.master.businesses.edit', $business))->assertOk();
    }
}
