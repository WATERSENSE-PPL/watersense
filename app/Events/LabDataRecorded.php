<?php

namespace App\Events;

use App\Models\LabData;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LabDataRecorded
{
    use Dispatchable, SerializesModels;

    public function __construct(public LabData $labData)
    {
        //
    }
}
