<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\ApiService;
use App\Models\ApiToken;
use App\Models\TokenType;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GrantProviderAccessCommand extends Command
{
    protected $signature = 'provider:grant
                            {cabinet_id}
                            {provider_slug}
                            {auth_kind}
                            {--secret=}
                            {--login=}
                            {--password=}
                            {--extra=}';

    protected $description = 'Grant provider credentials to a cabinet';

    public function handle(): int
    {
        $cabinet = Account::query()->find((int) $this->argument('cabinet_id'));
        $provider = ApiService::query()->where('code', Str::lower((string) $this->argument('provider_slug')))->first();
        $authKind = TokenType::query()->where('code', Str::lower((string) $this->argument('auth_kind')))->first();

        if (! $cabinet || ! $provider || ! $authKind) {
            $this->error('Cabinet, provider, or auth kind missing.');

            return self::FAILURE;
        }

        $allowed = $provider->tokenTypes()->where('token_types.id', $authKind->id)->exists();

        if (! $allowed) {
            $this->error("Auth kind {$authKind->code} is not linked to provider {$provider->code}");

            return self::FAILURE;
        }

        $extra = null;
        $extraRaw = $this->option('extra');

        if (is_string($extraRaw) && $extraRaw !== '') {
            $decoded = json_decode($extraRaw, true);

            if (! is_array($decoded)) {
                $this->error('Extra must be valid JSON.');

                return self::FAILURE;
            }

            $extra = $decoded;
        }

        $grant = ApiToken::query()->updateOrCreate(
            [
                'account_id' => $cabinet->id,
                'api_service_id' => $provider->id,
                'token_type_id' => $authKind->id,
            ],
            [
                'token' => $this->option('secret') ?: null,
                'login' => $this->option('login') ?: null,
                'password' => $this->option('password') ?: null,
                'meta' => $extra,
            ],
        );

        $this->info("Grant #{$grant->id} saved for cabinet #{$cabinet->id}");

        return self::SUCCESS;
    }
}
