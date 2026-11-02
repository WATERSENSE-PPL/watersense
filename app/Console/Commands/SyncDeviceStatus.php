<?php

namespace App\Console\Commands;

use App\Models\Device;
use Illuminate\Console\Command;

/**
 * WAT-5. API sensor menandai perangkat online saat data masuk, tetapi tidak
 * ada yang menandainya offline saat data berhenti. Perintah ini menutup celah
 * itu supaya kolom devices.status (dipakai dashboard usaha) tetap sesuai.
 */
class SyncDeviceStatus extends Command
{
    protected $signature = 'devices:sync-status';

    protected $description = 'Tandai perangkat yang berhenti mengirim data sebagai offline';

    public function handle(): int
    {
        $jumlah = Device::query()
            ->where('status', 'online')
            ->silent()
            ->update(['status' => 'offline']);

        $this->info("{$jumlah} perangkat ditandai offline.");

        return self::SUCCESS;
    }
}
