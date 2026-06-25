<?php

namespace App\Console\Commands;

use App\Models\TokenType;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class DefineAuthKindCommand extends Command
{
    protected $signature = 'auth-kind:define {slug} {label}';

    protected $description = 'Define an authentication scheme kind';

    public function handle(): int
    {
        $kind = TokenType::query()->updateOrCreate(
            ['code' => Str::lower((string) $this->argument('slug'))],
            ['name' => (string) $this->argument('label')],
        );

        $this->info("Auth kind #{$kind->id}: {$kind->code}");

        return self::SUCCESS;
    }
}
