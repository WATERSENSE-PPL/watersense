<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IncidentPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_foto_bukti_terhubung_dengan_insiden(): void
    {
        $incident = Incident::factory()->create();
        $user = User::factory()->create(['role' => Role::TeknisiOperasional]);

        $photo = $incident->photos()->create([
            'photo_path' => 'incident-photos/contoh.jpg',
            'uploaded_by' => $user->id,
        ]);

        $this->assertSame(1, $incident->fresh()->photos->count());
        $this->assertDatabaseHas('incident_photos', [
            'id' => $photo->id,
            'incident_id' => $incident->id,
            'uploaded_by' => $user->id,
        ]);
        $this->assertSame($user->id, $photo->uploader->id);
    }

    public function test_foto_terhapus_bila_insiden_dihapus(): void
    {
        $incident = Incident::factory()->create();
        $user = User::factory()->create(['role' => Role::TeknisiOperasional]);

        $incident->photos()->create([
            'photo_path' => 'incident-photos/contoh.jpg',
            'uploaded_by' => $user->id,
        ]);

        $incident->delete();

        $this->assertDatabaseMissing('incident_photos', ['incident_id' => $incident->id]);
    }

    public function test_teknisi_operasional_dapat_mengunggah_foto_bukti(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $incident = Incident::factory()->create(['status' => 'in_progress']);

        $response = $this->actingAs($user)->post(route('teknisi.insiden.store-photo', $incident), [
            'photo' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
        ]);

        $response->assertRedirect(route('teknisi.insiden.show', $incident));

        Storage::disk('public')->assertExists($incident->fresh()->photos->first()->photo_path);
        $this->assertDatabaseHas('incident_photos', [
            'incident_id' => $incident->id,
            'uploaded_by' => $user->id,
        ]);

        $this->followRedirects($response)->assertSee('incident-photos');
    }

    public function test_format_foto_tidak_valid_ditolak(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $incident = Incident::factory()->create(['status' => 'in_progress']);

        $this->actingAs($user)
            ->from(route('teknisi.insiden.show', $incident))
            ->post(route('teknisi.insiden.store-photo', $incident), [
                'photo' => UploadedFile::fake()->create('bukti.txt', 1, 'text/plain'),
            ])
            ->assertRedirect(route('teknisi.insiden.show', $incident))
            ->assertSessionHasErrors(['photo' => 'Foto bukti harus berformat JPG atau PNG.']);

        $this->assertDatabaseCount('incident_photos', 0);
    }

    public function test_ukuran_foto_melebihi_batas_ditolak(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $incident = Incident::factory()->create(['status' => 'in_progress']);

        $this->actingAs($user)
            ->from(route('teknisi.insiden.show', $incident))
            ->post(route('teknisi.insiden.store-photo', $incident), [
                'photo' => UploadedFile::fake()->create('bukti.jpg', 3000, 'image/jpeg'),
            ])
            ->assertSessionHasErrors(['photo' => 'Ukuran foto bukti maksimal 2 MB.']);

        $this->assertDatabaseCount('incident_photos', 0);
    }

    public function test_peran_lain_ditolak_saat_mengunggah_foto(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => Role::PelakuUsaha]);
        $incident = Incident::factory()->create(['status' => 'in_progress']);

        $this->actingAs($user)->post(route('teknisi.insiden.store-photo', $incident), [
            'photo' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
        ])->assertStatus(403);

        $this->assertDatabaseCount('incident_photos', 0);
    }
}
