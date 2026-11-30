<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LabData extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lab_data';

    protected $fillable = [
        'business_id',
        'device_id',
        'input_by',
        'lab_data_schedule_id',
        'waste_type',
        'process_stage',
        'sampled_at',
        'lab_name',
        'ph',
        'bod',
        'cod',
        'tss',
        'oil_grease',
        'notes',
    ];

    protected $casts = [
        'sampled_at' => 'date',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'input_by');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(LabDataSchedule::class, 'lab_data_schedule_id');
    }

    public function scopeForBusiness($query, int $id)
    {
        return $query->where('business_id', $id);
    }
}
