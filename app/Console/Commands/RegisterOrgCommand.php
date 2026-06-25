<?php

namespace App\Console\Commands;

use App\Models\Company;
use Illuminate\Console\Command;

class RegisterOrgCommand extends Command
{
    protected $signature = 'org:add {title}';

    protected $description = 'Register a new organisation';

    public function handle(): int
    {
        $org = Company::query()->firstOrCreate([
            'name' => (string) $this->argument('title'),
        ]);

        $this->info("Org #{$org->id}: {$org->name}");

        return self::SUCCESS;
    }
}
