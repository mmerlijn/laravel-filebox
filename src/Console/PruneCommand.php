<?php

namespace Mmerlijn\Filebox\Console;

use Illuminate\Console\Command;
use Mmerlijn\Filebox\FileboxManager;

class PruneCommand extends Command
{
    protected $signature = 'filebox:prune {--dry-run : Toon welke bestanden verwijderd zouden worden}';

    protected $description = 'Verwijder bestanden die langer bewaard zijn dan de ingestelde termijn.';

    public function handle(FileboxManager $filebox): int
    {
        $removed = $filebox->prune(dryRun: (bool) $this->option('dry-run'));

        if ($this->option('dry-run')) {
            $this->info(count($removed).' bestand(en) zouden worden verwijderd.');
            foreach ($removed as $path) {
                $this->line($path);
            }

            return self::SUCCESS;
        }

        $this->info(count($removed).' oud(e) bestand(en) verwijderd.');

        return self::SUCCESS;
    }
}
