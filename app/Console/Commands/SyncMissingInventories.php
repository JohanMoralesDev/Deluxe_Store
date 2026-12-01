<?php

namespace App\Console\Commands;

use App\Services\InventoryService;
use Illuminate\Console\Command;

class SyncMissingInventories extends Command
{
    protected $signature = 'inventory:sync-missing {--dry-run : Count missing inventory rows without creating them}';

    protected $description = 'Create zero-stock inventory rows for products that are missing one';

    public function handle(InventoryService $inventoryService): int
    {
        $count = $inventoryService->syncMissingInventories($this->option('dry-run'));

        if ($this->option('dry-run')) {
            $this->info("{$count} producto(s) no tienen registro de inventario.");

            return self::SUCCESS;
        }

        $this->info("Se crearon {$count} registro(s) de inventario faltante(s).");

        return self::SUCCESS;
    }
}
