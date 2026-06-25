<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class RemoteFeedGateway
{
    public function iteratePages(string $path, array $credentials, array $params = []): \Generator
    {
        $pageNum = 1;
        $totalPages = 1;

        do {
            $pageParams = array_merge($params, [
                'page' => $pageNum,
                'limit' => config('remote_feed.page_size', 500),
            ]);

            $scheme = (string) ($credentials['type'] ?? 'api-key');
            $this->trace("{$path} p={$pageNum} auth={$scheme}");
            $response = $this->getWithBackoff($path, $pageParams, $credentials);

            $body = $response->json();
            $rows = $body['data'] ?? [];

            if (! is_array($rows)) {
                throw new RuntimeException("Bad payload shape for {$path}");
            }

            $this->trace("{$path} p={$pageNum} got ".count($rows).' rows');
            yield $rows;

            $totalPages = (int) ($body['meta']['last_page'] ?? $pageNum);
            $pageNum++;
        } while ($pageNum <= $totalPages);
    }

    public function endpointUrl(string $path): string
    {
        return config('remote_feed.source_url').'/'.ltrim($path, '/');
    }

    private function getWithBackoff(string $path, array $params, array $credentials): Response
    {
        $cap = max((int) config('remote_feed.retry_count', 5), 1);
        $round = 1;

        while ($round <= $cap) {
            try {
                [$http, $query] = $this->prepareHttp($credentials, $params);
                $response = $http->get($this->endpointUrl($path), $query);
            } catch (Throwable $e) {
                if ($round >= $cap) {
                    throw $e;
                }

                $wait = $this->backoffMs($round);
                $this->trace("network error attempt {$round}/{$cap}: {$e->getMessage()}, sleep {$wait}ms");
                usleep($wait * 1000);
                $round++;

                continue;
            }

            if (! $this->rateLimited($response)) {
                $response->throw();

                return $response;
            }

            $wait = $this->backoffMs($round);
            $note = "rate limit on {$path} ({$round}/{$cap}), sleep {$wait}ms";
            Log::warning($note);
            $this->trace($note);

            if ($round >= $cap) {
                throw new RuntimeException("Rate limit on {$path}: gave up after {$cap} tries.");
            }

            usleep($wait * 1000);
            $round++;
        }

        throw new RuntimeException("Unexpected exit while fetching {$path}");
    }

    private function backoffMs(int $round): int
    {
        $base = max((int) config('remote_feed.retry_pause_ms', 1000), 100);

        return $base * (2 ** max($round - 1, 0));
    }

    private function rateLimited(Response $response): bool
    {
        if ($response->status() === 429) {
            return true;
        }

        return Str::contains(Str::lower((string) $response->body()), 'too many requests');
    }

    private function prepareHttp(array $credentials, array $params): array
    {
        $http = Http::timeout(120)->acceptJson();
        $kind = Str::lower((string) ($credentials['type'] ?? 'api-key'));

        return match ($kind) {
            'api-key' => $this->withQueryKey($http, $credentials, $params),
            'bearer' => $this->withBearer($http, $credentials, $params),
            'login-password' => $this->withBasic($http, $credentials, $params),
            default => throw new RuntimeException("Unknown auth kind: {$kind}"),
        };
    }

    private function withQueryKey(PendingRequest $http, array $credentials, array $params): array
    {
        $secret = trim((string) ($credentials['token'] ?? ''));

        if ($secret === '') {
            throw new RuntimeException('Query key is blank.');
        }

        $params['key'] = $secret;

        return [$http, $params];
    }

    private function withBearer(PendingRequest $http, array $credentials, array $params): array
    {
        $secret = trim((string) ($credentials['token'] ?? ''));

        if ($secret === '') {
            throw new RuntimeException('Bearer token is blank.');
        }

        return [$http->withToken($secret), $params];
    }

    private function withBasic(PendingRequest $http, array $credentials, array $params): array
    {
        $login = (string) ($credentials['login'] ?? '');
        $password = (string) ($credentials['password'] ?? '');

        if ($login === '' || $password === '') {
            throw new RuntimeException('Basic auth needs login and password.');
        }

        return [$http->withBasicAuth($login, $password), $params];
    }

    private function trace(string $line): void
    {
        Log::debug($line);

        if (PHP_SAPI === 'cli') {
            fwrite(STDOUT, "[feed] {$line}".PHP_EOL);
        }
    }
}
