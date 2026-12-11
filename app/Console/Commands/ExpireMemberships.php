<?php

namespace App\Console\Commands;

use App\Services\MembershipService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('memberships:expire')]
#[Description('Degrada a gratuito a los usuarios con membresía vencida.')]
class ExpireMemberships extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(MembershipService $memberships): int
    {
        $expired = $memberships->expire();

        $this->components->info("Membresías vencidas actualizadas: {$expired}.");

        return self::SUCCESS;
    }
}
