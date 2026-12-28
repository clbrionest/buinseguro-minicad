<?php

namespace App\Console\Commands;

use App\Services\ProcedureSearchIndexService;
use Illuminate\Console\Command;

class ReindexProcedureSearchCommand extends Command
{
    protected $signature = 'cad:reindex-search';

    protected $description = 'Reconstruye el índice consolidado de búsqueda profunda para todos los procedimientos (bitácora, metadatos y llamadas).';

    public function handle(): int
    {
        $count = ProcedureSearchIndexService::reindexAll();
        $this->info("Índice de búsqueda reconstruido correctamente ({$count} procedimientos indexados).");

        return self::SUCCESS;
    }
}
