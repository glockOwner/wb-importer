<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Services\CatalogIngestionPipeline;
use Illuminate\Console\Command;

class RunCatalogImportCommand extends Command
{
    protected $signature = 'catalog:import
                            {--resources=* : sales,orders,balances,receipts}
                            {--since= : Y-m-d}
                            {--until= : Y-m-d}
                            {--balance-on= : Y-m-d for warehouse snapshot}
                            {--cabinet=* : Limit to specific cabinet IDs}';

    protected $description = 'Pull remote catalog data into local tables';

    public function handle(CatalogIngestionPipeline $pipeline): int
    {
        $since = $this->option('since') ?: config('remote_feed.import_since');
        $until = $this->option('until') ?: config('remote_feed.import_until');
        $resources = $this->option('resources') ?: ['sales', 'orders', 'balances', 'receipts'];
        $cabinetIds = array_filter((array) $this->option('cabinet'));

        $cabinets = Account::query()
            ->where('is_active', true)
            ->when($cabinetIds !== [], fn ($query) => $query->whereIn('id', $cabinetIds))
            ->orderBy('id')
            ->get();

        if ($cabinets->isEmpty()) {
            $this->warn('Nothing to import — no active cabinets.');

            return self::SUCCESS;
        }

        $this->info("Window: {$since} .. {$until}");

        foreach ($cabinets as $cabinet) {
            $this->info("Cabinet #{$cabinet->id}: {$cabinet->name}");

            foreach ($resources as $resource) {
                try {
                    $count = match ($resource) {
                        'sales' => $pipeline->ingestSales($cabinet, $since, $until),
                        'orders' => $pipeline->ingestOrders($cabinet, $since, $until),
                        'receipts' => $pipeline->ingestReceipts($cabinet, $since, $until),
                        'balances' => $pipeline->ingestBalances($cabinet, $this->option('balance-on')),
                        default => null,
                    };
                } catch (\Throwable $e) {
                    $this->error("cabinet={$cabinet->id}; {$resource}: {$e->getMessage()}");

                    continue;
                }

                if ($count === null) {
                    $this->warn("Skip unknown resource: {$resource}");

                    continue;
                }

                $this->line(sprintf('cabinet=%-4d %-10s %d rows', $cabinet->id, $resource, $count));
            }
        }

        $this->info('Import finished.');

        return self::SUCCESS;
    }
}
