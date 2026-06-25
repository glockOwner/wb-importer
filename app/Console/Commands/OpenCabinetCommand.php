<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\Company;
use Illuminate\Console\Command;

class OpenCabinetCommand extends Command
{
    protected $signature = 'cabinet:add {org_id} {label} {--disabled}';

    protected $description = 'Open a seller cabinet under an organisation';

    public function handle(): int
    {
        $org = Company::query()->find((int) $this->argument('org_id'));

        if (! $org) {
            $this->error('Organisation not found.');

            return self::FAILURE;
        }

        $cabinet = Account::query()->firstOrCreate(
            [
                'company_id' => $org->id,
                'name' => (string) $this->argument('label'),
            ],
            [
                'is_active' => ! $this->option('disabled'),
            ],
        );

        if ($cabinet->exists && $cabinet->wasRecentlyCreated === false) {
            $cabinet->is_active = ! $this->option('disabled');
            $cabinet->save();
        }

        $this->info("Cabinet #{$cabinet->id}: {$cabinet->name}, active=".((int) $cabinet->is_active));

        return self::SUCCESS;
    }
}
