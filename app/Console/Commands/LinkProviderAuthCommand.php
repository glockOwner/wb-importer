<?php

namespace App\Console\Commands;

use App\Models\ApiService;
use App\Models\TokenType;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class LinkProviderAuthCommand extends Command
{
    protected $signature = 'provider:allow-auth {provider_slug} {auth_kind}';

    protected $description = 'Link an auth kind to a provider';

    public function handle(): int
    {
        $provider = ApiService::query()->where('code', Str::lower((string) $this->argument('provider_slug')))->first();
        $authKind = TokenType::query()->where('code', Str::lower((string) $this->argument('auth_kind')))->first();

        if (! $provider || ! $authKind) {
            $this->error('Provider or auth kind not found.');

            return self::FAILURE;
        }

        $provider->tokenTypes()->syncWithoutDetaching([$authKind->id]);

        $this->info("Linked {$authKind->code} -> {$provider->code}");

        return self::SUCCESS;
    }
}
