<?php

namespace App\Services;

use App\Models\Account;
use App\Models\ApiToken;
use App\Models\SupplyReceipt;
use App\Models\TradeOrder;
use App\Models\TradeSale;
use App\Models\WarehouseBalance;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class CatalogIngestionPipeline
{
    public function __construct(
        private readonly RemoteFeedGateway $gateway,
    ) {
    }

    public function ingestSales(Account $account, string $since, string $until): int
    {
        $since = $this->continueFromLastDate($account, TradeSale::class, $since);

        return $this->ingestResource(
            $account,
            'sales',
            ['dateFrom' => $since, 'dateTo' => $until],
            fn (array $row) => TradeSale::query()->updateOrCreate(
                [
                    'account_id' => $account->id,
                    'g_number' => (string) $row['g_number'],
                ],
                $this->normalizeSale($row, $account),
            ),
        );
    }

    public function ingestOrders(Account $account, string $since, string $until): int
    {
        $since = $this->continueFromLastDate($account, TradeOrder::class, $since);

        return $this->ingestResource(
            $account,
            'orders',
            ['dateFrom' => $since, 'dateTo' => $until],
            fn (array $row) => TradeOrder::query()->updateOrCreate(
                [
                    'account_id' => $account->id,
                    'g_number' => (string) $row['g_number'],
                ],
                $this->normalizeOrder($row, $account),
            ),
        );
    }

    public function ingestReceipts(Account $account, string $since, string $until): int
    {
        $since = $this->continueFromLastDate($account, SupplyReceipt::class, $since);

        return $this->ingestResource(
            $account,
            'incomes',
            ['dateFrom' => $since, 'dateTo' => $until],
            fn (array $row) => SupplyReceipt::query()->updateOrCreate(
                [
                    'account_id' => $account->id,
                    'income_id' => $this->asInteger($row['income_id']),
                ],
                $this->normalizeReceipt($row, $account),
            ),
        );
    }

    public function ingestBalances(Account $account, ?string $onDate = null): int
    {
        $balanceOn = $onDate ?? Carbon::today()->format('Y-m-d');

        return $this->ingestResource(
            $account,
            'stocks',
            ['dateFrom' => $balanceOn],
            fn (array $row) => WarehouseBalance::query()->updateOrCreate(
                [
                    'account_id' => $account->id,
                    'stock_date' => $balanceOn,
                    'barcode' => $this->asInteger($row['barcode'] ?? null),
                    'warehouse_name' => $row['warehouse_name'] ?? null,
                    'nm_id' => $this->asInteger($row['nm_id'] ?? null),
                    'tech_size' => $row['tech_size'] ?? null,
                    'supplier_article' => $row['supplier_article'] ?? null,
                ],
                $this->normalizeBalance($row, $balanceOn, $account),
            ),
        );
    }

    private function ingestResource(Account $account, string $resource, array $params, callable $store): int
    {
        $credentials = $this->pickCredentials($account);
        $written = 0;
        $scheme = (string) ($credentials['type'] ?? 'api-key');

        $this->trace("start {$resource} cabinet={$account->id} auth={$scheme}");

        foreach ($this->gateway->iteratePages('/api/'.$resource, $credentials, $params) as $batch) {
            $this->trace("batch {$resource} cabinet={$account->id} size=".count($batch));

            foreach ($batch as $row) {
                if (! is_array($row) || $row === []) {
                    continue;
                }

                $store($row);
                $written++;
            }
        }

        Log::info("catalog import [{$resource}] cabinet={$account->id} wrote {$written}");
        $this->trace("done {$resource} cabinet={$account->id} wrote={$written}");

        return $written;
    }

    private function normalizeSale(array $row, Account $account): array
    {
        return [
            'account_id' => $account->id,
            'date' => $row['date'] ?? null,
            'last_change_date' => $row['last_change_date'] ?? null,
            'supplier_article' => $row['supplier_article'] ?? null,
            'tech_size' => $row['tech_size'] ?? null,
            'barcode' => $this->asInteger($row['barcode'] ?? null),
            'total_price' => $row['total_price'] ?? null,
            'discount_percent' => $row['discount_percent'] ?? null,
            'is_supply' => (bool) ($row['is_supply'] ?? false),
            'is_realization' => (bool) ($row['is_realization'] ?? false),
            'promo_code_discount' => $row['promo_code_discount'] ?? null,
            'warehouse_name' => $row['warehouse_name'] ?? null,
            'country_name' => $row['country_name'] ?? null,
            'oblast_okrug_name' => $row['oblast_okrug_name'] ?? null,
            'region_name' => $row['region_name'] ?? null,
            'income_id' => $this->asInteger($row['income_id'] ?? null),
            'sale_id' => $row['sale_id'] ?? null,
            'odid' => $row['odid'] ?? null,
            'spp' => $row['spp'] ?? null,
            'for_pay' => $row['for_pay'] ?? null,
            'finished_price' => $row['finished_price'] ?? null,
            'price_with_disc' => $row['price_with_disc'] ?? null,
            'nm_id' => $this->asInteger($row['nm_id'] ?? null),
            'subject' => $row['subject'] ?? null,
            'category' => $row['category'] ?? null,
            'brand' => $row['brand'] ?? null,
            'is_storno' => $row['is_storno'] ?? null,
        ];
    }

    private function normalizeOrder(array $row, Account $account): array
    {
        return [
            'account_id' => $account->id,
            'date' => $row['date'] ?? null,
            'last_change_date' => $row['last_change_date'] ?? null,
            'supplier_article' => $row['supplier_article'] ?? null,
            'tech_size' => $row['tech_size'] ?? null,
            'barcode' => $this->asInteger($row['barcode'] ?? null),
            'total_price' => $row['total_price'] ?? null,
            'discount_percent' => $row['discount_percent'] ?? null,
            'warehouse_name' => $row['warehouse_name'] ?? null,
            'oblast' => $row['oblast'] ?? null,
            'income_id' => $this->asInteger($row['income_id'] ?? null),
            'odid' => $row['odid'] ?? null,
            'nm_id' => $this->asInteger($row['nm_id'] ?? null),
            'subject' => $row['subject'] ?? null,
            'category' => $row['category'] ?? null,
            'brand' => $row['brand'] ?? null,
            'is_cancel' => (bool) ($row['is_cancel'] ?? false),
            'cancel_dt' => $row['cancel_dt'] ?? null,
        ];
    }

    private function normalizeReceipt(array $row, Account $account): array
    {
        return [
            'account_id' => $account->id,
            'number' => $row['number'] ?? null,
            'date' => $row['date'] ?? null,
            'last_change_date' => $row['last_change_date'] ?? null,
            'supplier_article' => $row['supplier_article'] ?? null,
            'tech_size' => $row['tech_size'] ?? null,
            'barcode' => $this->asInteger($row['barcode'] ?? null),
            'quantity' => $row['quantity'] ?? null,
            'total_price' => $row['total_price'] ?? null,
            'date_close' => $row['date_close'] ?? null,
            'warehouse_name' => $row['warehouse_name'] ?? null,
            'nm_id' => $this->asInteger($row['nm_id'] ?? null),
        ];
    }

    private function normalizeBalance(array $row, string $balanceOn, Account $account): array
    {
        return [
            'account_id' => $account->id,
            'stock_date' => $balanceOn,
            'last_change_date' => $row['last_change_date'] ?? null,
            'supplier_article' => $row['supplier_article'] ?? null,
            'tech_size' => $row['tech_size'] ?? null,
            'barcode' => $this->asInteger($row['barcode'] ?? null),
            'quantity' => $row['quantity'] ?? null,
            'is_supply' => Arr::get($row, 'is_supply'),
            'is_realization' => Arr::get($row, 'is_realization'),
            'quantity_full' => $row['quantity_full'] ?? null,
            'quantity_not_in_orders' => $row['quantity_not_in_orders'] ?? null,
            'warehouse_name' => $row['warehouse_name'] ?? null,
            'in_way_to_client' => $row['in_way_to_client'] ?? null,
            'in_way_from_client' => $row['in_way_from_client'] ?? null,
            'nm_id' => $this->asInteger($row['nm_id'] ?? null),
            'subject' => $row['subject'] ?? null,
            'category' => $row['category'] ?? null,
            'brand' => $row['brand'] ?? null,
            'sc_code' => $row['sc_code'] ?? null,
            'price' => $row['price'] ?? null,
            'discount' => $row['discount'] ?? null,
        ];
    }

    private function asInteger(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function pickCredentials(Account $account): array
    {
        $provider = (string) config('remote_feed.provider_code', 'demo');
        $order = array_values(config('remote_feed.auth_precedence', []));

        $tokens = ApiToken::query()
            ->with('tokenType')
            ->where('account_id', $account->id)
            ->whereHas('apiService', fn ($query) => $query->where('code', $provider))
            ->get();

        foreach ($order as $preferred) {
            $hit = $tokens->first(
                fn (ApiToken $token) => ($token->tokenType?->code ?? null) === $preferred
            );

            if ($hit) {
                $credentials = $this->credentialsFromToken($hit);

                if ($credentials !== null) {
                    return $credentials;
                }
            }
        }

        foreach ($tokens->sortByDesc('updated_at') as $token) {
            $credentials = $this->credentialsFromToken($token);

            if ($credentials !== null) {
                return $credentials;
            }
        }

        $fallback = (string) config('remote_feed.fallback_key', '');

        if ($fallback !== '') {
            return [
                'type' => 'api-key',
                'token' => $fallback,
            ];
        }

        throw new \RuntimeException("No credentials for cabinet_id={$account->id}");
    }

    private function credentialsFromToken(ApiToken $token): ?array
    {
        $code = $token->tokenType?->code;

        if (! $code) {
            return null;
        }

        $code = strtolower($code);

        return match ($code) {
            'api-key' => $token->token
                ? ['type' => 'api-key', 'token' => $token->token]
                : null,
            'bearer' => $token->token
                ? ['type' => 'bearer', 'token' => $token->token]
                : null,
            'login-password' => ($token->login && $token->password)
                ? ['type' => 'login-password', 'login' => $token->login, 'password' => $token->password]
                : null,
            default => null,
        };
    }

    private function continueFromLastDate(Account $account, string $modelClass, string $fallback): string
    {
        $last = $modelClass::query()
            ->where('account_id', $account->id)
            ->max('date');

        if (! $last) {
            return $fallback;
        }

        return Carbon::parse($last)->format('Y-m-d');
    }

    private function trace(string $line): void
    {
        Log::debug($line);

        if (PHP_SAPI === 'cli') {
            fwrite(STDOUT, "[feed] {$line}".PHP_EOL);
        }
    }
}
