<?php

namespace App\Console\Commands;

use App\Services\WalletService;
use Illuminate\Console\Command;

class MatureWalletHolds extends Command
{
    protected $signature = 'wallet:mature';

    protected $description = 'Move matured pending commission holds into the available bucket.';

    public function handle(WalletService $wallet): int
    {
        $count = $wallet->matureHolds();
        $this->info("Matured {$count} hold(s).");

        return self::SUCCESS;
    }
}
