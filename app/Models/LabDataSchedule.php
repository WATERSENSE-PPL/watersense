<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDevice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class LabDataSchedule extends Model
{
    use BelongsToDevice;

    public const FREQUENCY_ONCE = 'once';

    public const FREQUENCY_MONTHLY = 'monthly';

    protected $fillable = [
        'series_id',
        'business_id',
        'device_id',
        'waste_type',
        'process_stage',
        'scheduled_at',
        'frequency',
        'status',
        'created_by',
        'completed_at',
    ];

    protected $casts = [
        'scheduled_at' => 'date',
        'completed_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function labData(): HasOne
    {
        return $this->hasOne(LabData::class);
    }

    /** Whether a lab sample with these values fulfils this schedule. */
    public function matchesSample(array $sample): bool
    {
        return (int) $this->business_id === (int) $sample['business_id']
            && (int) $this->device_id === (int) ($sample['device_id'] ?: 0)
            && $this->waste_type === $sample['waste_type']
            && $this->process_stage === $sample['process_stage']
            && Carbon::parse($sample['sampled_at'])->gte($this->scheduled_at);
    }

    /** Marks the schedule done; a monthly schedule gets its next occurrence after the sample date. */
    public function complete(Carbon $sampledAt): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        if ($this->frequency !== self::FREQUENCY_MONTHLY) {
            return;
        }

        $nextDate = $this->scheduled_at->copy()->addMonthNoOverflow();

        while ($nextDate->lte($sampledAt)) {
            $nextDate->addMonthNoOverflow();
        }

        static::query()->create([
            'series_id' => $this->series_id,
            'business_id' => $this->business_id,
            'device_id' => $this->device_id,
            'waste_type' => $this->waste_type,
            'process_stage' => $this->process_stage,
            'scheduled_at' => $nextDate->toDateString(),
            'frequency' => $this->frequency,
            'status' => 'scheduled',
            'created_by' => $this->created_by,
        ]);
    }
}
