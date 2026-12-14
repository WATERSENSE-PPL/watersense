<?php

namespace App\Models\Concerns;

use App\Models\Device;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** For models with a device_id column. */
trait BelongsToDevice
{
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
