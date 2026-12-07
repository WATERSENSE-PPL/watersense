<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\LabDataSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LabDataScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_teknisi_can_create_monthly_lab_schedule_and_owner_sees_only_owned_schedules(): void
    {
        $technician = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $otherOwner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $otherBusiness = Business::factory()->create(['owner_id' => $otherOwner->id]);
        $device = Device::factory()->create(['business_id' => $business->id]);
        $otherDevice = Device::factory()->create(['business_id' => $otherBusiness->id]);

        $this->actingAs($technician)
            ->post(route('teknisi.lab-data-schedules.store'), [
                'business_id' => $business->id,
                'device_id' => $device->id,
                'waste_type' => 'treated',
                'process_stage' => 'pemisahan',
                'scheduled_at' => today()->addWeek()->toDateString(),
                'frequency' => LabDataSchedule::FREQUENCY_MONTHLY,
            ])
            ->assertRedirect(route('teknisi.lab-data-schedules.index'))
            ->assertSessionHas('status');

        LabDataSchedule::query()->create([
            'series_id' => 'a15a0240-74f4-4c8f-a41b-7edee3bb0611',
            'business_id' => $otherBusiness->id,
            'device_id' => $otherDevice->id,
            'waste_type' => 'raw',
            'scheduled_at' => today()->toDateString(),
            'frequency' => LabDataSchedule::FREQUENCY_ONCE,
            'status' => 'scheduled',
            'created_by' => $technician->id,
        ]);

        $this->actingAs($owner)
            ->get(route('usaha.jadwal-data-lab.index'))
            ->assertOk()
            ->assertSee($device->device_code)
            ->assertDontSee($otherDevice->device_code);

        $this->assertDatabaseHas('lab_data_schedules', [
            'business_id' => $business->id,
            'frequency' => 'monthly',
            'status' => 'scheduled',
        ]);
    }

    public function test_lab_result_completes_schedule_and_creates_next_month_occurrence(): void
    {
        $technician = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();
        $device = Device::factory()->create(['business_id' => $business->id]);
        $schedule = $this->schedule($business, $device, $technician, 'monthly');

        $this->actingAs($technician)
            ->get(route('teknisi.lab-data-schedules.index'))
            ->assertOk()
            ->assertSee('Buat jadwal sampling')
            ->assertSee($device->device_code);

        $this->actingAs($technician)
            ->get(route('lab-data.create', ['schedule' => $schedule->id]))
            ->assertOk()
            ->assertSee('Jadwal sampling')
            ->assertSee($business->name);

        $this->actingAs($technician)
            ->post(route('lab-data.store'), $this->labDataInput($business, $device, $schedule))
            ->assertRedirect(route('lab-data.index'));

        $this->assertDatabaseHas('lab_data', [
            'business_id' => $business->id,
            'lab_data_schedule_id' => $schedule->id,
        ]);
        $this->assertDatabaseHas('lab_data_schedules', [
            'id' => $schedule->id,
            'status' => 'completed',
        ]);

        $nextSchedule = LabDataSchedule::query()->where('series_id', $schedule->series_id)
            ->where('status', 'scheduled')
            ->firstOrFail();
        $this->assertSame(today()->addMonthNoOverflow()->toDateString(), $nextSchedule->scheduled_at->toDateString());
    }

    public function test_one_time_schedule_completes_without_creating_a_successor(): void
    {
        $technician = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();
        $device = Device::factory()->create(['business_id' => $business->id]);
        $schedule = $this->schedule($business, $device, $technician, 'once');

        $this->actingAs($technician)->post(route('lab-data.store'), $this->labDataInput($business, $device, $schedule))
            ->assertRedirect(route('lab-data.index'));

        $this->assertDatabaseHas('lab_data_schedules', ['id' => $schedule->id, 'status' => 'completed']);
        $this->assertDatabaseCount('lab_data_schedules', 1);
    }

    public function test_lab_input_must_match_the_selected_schedule(): void
    {
        $technician = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();
        $device = Device::factory()->create(['business_id' => $business->id]);
        $schedule = $this->schedule($business, $device, $technician, 'once');
        $input = $this->labDataInput($business, $device, $schedule);
        $input['waste_type'] = 'raw';

        $this->actingAs($technician)
            ->from(route('lab-data.create'))
            ->post(route('lab-data.store'), $input)
            ->assertRedirect(route('lab-data.create'))
            ->assertSessionHasErrors('lab_data_schedule_id');

        $this->assertDatabaseCount('lab_data', 0);
        $this->assertDatabaseHas('lab_data_schedules', ['id' => $schedule->id, 'status' => 'scheduled']);
    }

    public function test_non_technician_cannot_create_lab_schedule(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($owner)
            ->post(route('teknisi.lab-data-schedules.store'), [
                'business_id' => $business->id,
                'waste_type' => 'raw',
                'scheduled_at' => today()->toDateString(),
                'frequency' => 'once',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('lab_data_schedules', 0);
    }

    private function schedule(Business $business, Device $device, User $technician, string $frequency): LabDataSchedule
    {
        return LabDataSchedule::query()->create([
            'series_id' => (string) str()->uuid(),
            'business_id' => $business->id,
            'device_id' => $device->id,
            'waste_type' => 'treated',
            'process_stage' => 'pemisahan',
            'scheduled_at' => today()->toDateString(),
            'frequency' => $frequency,
            'status' => 'scheduled',
            'created_by' => $technician->id,
        ]);
    }

    private function labDataInput(Business $business, Device $device, LabDataSchedule $schedule): array
    {
        return [
            'business_id' => $business->id,
            'device_id' => $device->id,
            'lab_data_schedule_id' => $schedule->id,
            'waste_type' => 'treated',
            'process_stage' => 'pemisahan',
            'sampled_at' => today()->toDateString(),
            'lab_name' => 'Lab Test',
            'ph' => 7.2,
            'bod' => 28,
            'cod' => 95,
            'tss' => 22,
            'oil_grease' => 4,
        ];
    }
}
