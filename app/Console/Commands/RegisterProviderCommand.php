<?php

namespace App\Console\Commands;

use App\Models\ApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class RegisterProviderCommand extends Command
{
    protected $signature = 'provider:register {slug} {label}';

    protected $description = 'Register an external data provider';

    public function handle(): int
    {
        $provider = ApiService::query()->updateOrCreate(
            ['code' => Str::lower((string) $this->argument('slug'))],
            ['name' => (string) $this->argument('label')],
        );

        $this->info("Provider #{$provider->id}: {$provider->code}");

        return self::SUCCESS;
    }
}
