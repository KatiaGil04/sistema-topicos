<?php

namespace App\Console\Commands;

use App\Models\Contract;
use Illuminate\Console\Command;

class ExpireContracts extends Command
{
    /**
     * @var string
     */
    protected $signature = 'contracts:expire';

    /**
     * @var string
     */
    protected $description = 'Da de baja los contratos activos cuya fecha de finalización ya pasó';

    public function handle(): int
    {
        $expiredCount = Contract::expired()->update(['status' => Contract::STATUS_INACTIVE]);

        $this->info("Contratos dados de baja: {$expiredCount}");

        return self::SUCCESS;
    }
}
