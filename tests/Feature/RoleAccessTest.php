<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Daftar halaman dan role yang diizinkan.
     * Tambahkan baris baru di sini setiap ada halaman baru.
     */
    private static function izinPerUrl(): array
    {
        return [
            '/usaha/dashboard' => [Role::PelakuUsaha],
            '/usaha/jadwal-pembersihan' => [Role::PelakuUsaha],
            '/teknisi/dashboard' => [Role::Teknisi, Role::TeknisiOperasional],
            '/teknisi/sensor' => [Role::Teknisi],
            '/teknisi/pengolahan' => [Role::Teknisi],
            '/teknisi/perawatan' => [Role::Teknisi],
            '/teknisi/monitoring-ec' => [Role::TeknisiOperasional],
            '/teknisi/monitoring-ec/latest' => [Role::TeknisiOperasional],
            '/teknisi/reaktor' => [Role::TeknisiOperasional],
            '/teknisi/reaktor/latest' => [Role::TeknisiOperasional],
            '/teknisi/perangkat' => [Role::TeknisiOperasional],
            '/teknisi/perangkat/daftar' => [Role::TeknisiOperasional],
            '/teknisi/perangkat/status' => [Role::TeknisiOperasional],
            '/teknisi/pembacaan-sensor' => [Role::TeknisiOperasional],
            '/teknisi/insiden' => [Role::TeknisiOperasional],
            '/teknisi/jadwal-pembersihan' => [Role::TeknisiOperasional],
            '/lab-data' => [Role::Teknisi, Role::TeknisiOperasional],
            '/lab-data/create' => [Role::Teknisi, Role::TeknisiOperasional],
            '/pengawas/dashboard' => [Role::PengawasKawasan],
            '/pengawas/histori-data' => [Role::PengawasKawasan],
        ];
    }

    public static function matriksAkses(): array
    {
        $kasus = [];

        foreach (Role::cases() as $role) {
            foreach (self::izinPerUrl() as $url => $diizinkan) {
                $status = in_array($role, $diizinkan, true) ? 200 : 403;
                $kasus["{$role->value} ke {$url} = {$status}"] = [$role, $url, $status];
            }
        }

        return $kasus;
    }

    #[DataProvider('matriksAkses')]
    public function test_akses_halaman_sesuai_role(Role $role, string $url, int $statusDiharapkan): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->get($url)->assertStatus($statusDiharapkan);
    }

    public static function semuaUrl(): array
    {
        return array_map(fn ($url) => [$url], array_keys(self::izinPerUrl()));
    }

    #[DataProvider('semuaUrl')]
    public function test_tamu_diarahkan_ke_login(string $url): void
    {
        $this->get($url)->assertRedirect(route('login'));
    }

    public static function tujuanDashboard(): array
    {
        return [
            'pelaku_usaha' => [Role::PelakuUsaha, '/usaha/dashboard'],
            'teknisi' => [Role::Teknisi, '/teknisi/dashboard'],
            'teknisi_operasional' => [Role::TeknisiOperasional, '/teknisi/dashboard'],
            'pengawas_kawasan' => [Role::PengawasKawasan, '/pengawas/dashboard'],
        ];
    }

    #[DataProvider('tujuanDashboard')]
    public function test_dashboard_mengarahkan_sesuai_role(Role $role, string $tujuan): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect($tujuan);
    }
}
