<?php

namespace App\Console\Commands;

use App\Models\TitleVisit;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('recommendations:prune-visits')]
#[Description('Elimina visitas privadas con más de 30 días de antigüedad.')]
class PruneTitleVisits extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $deleted = TitleVisit::query()
            ->where('visited_at', '<', now()->subDays(30))
            ->delete();

        $this->components->info("Visitas privadas eliminadas: {$deleted}.");

        return self::SUCCESS;
    }
}
