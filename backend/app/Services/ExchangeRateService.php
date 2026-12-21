<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class ExchangeRateService
{
    private const FRESH_KEY = 'exchange.usd_idr';

    private const STALE_KEY = 'exchange.usd_idr.stale';

    /**
     * @return array{base: string, quote: string, rate: float, updated_at: string|null, source: string}
     */
    public function usdToIdr(): array
    {
        $fresh = Cache::get(self::FRESH_KEY);
        if (is_array($fresh)) {
            return $fresh;
        }

        try {
            $rate = $this->fetchLiveRate();
            Cache::put(self::FRESH_KEY, $rate, now()->addSeconds(60));
            Cache::put(self::STALE_KEY, $rate, now()->addDay());

            return $rate;
        } catch (Throwable $exception) {
            $stale = Cache::get(self::STALE_KEY);
            if (is_array($stale)) {
                return $stale;
            }

            throw $exception;
        }
    }

    public function convertToIdr(float $amount, string $currency): int
    {
        if ($currency !== 'USD') {
            return (int) round($amount);
        }

        return (int) round($amount * $this->usdToIdr()['rate']);
    }

    /**
     * @return array{base: string, quote: string, rate: float, updated_at: string|null, source: string}
     */
    private function fetchLiveRate(): array
    {
        try {
            return $this->fromOpenErApi();
        } catch (Throwable) {
            return $this->fromCurrencyApi();
        }
    }

    /**
     * @return array{base: string, quote: string, rate: float, updated_at: string|null, source: string}
     */
    private function fromOpenErApi(): array
    {
        $payload = $this->client()
            ->get('https://open.er-api.com/v6/latest/USD')
            ->throw()
            ->json();

        $rate = $payload['rates']['IDR'] ?? null;
        if (! is_numeric($rate) || (float) $rate <= 0) {
            throw new RuntimeException('Kurs USD ke IDR tidak tersedia.');
        }

        return [
            'base' => 'USD',
            'quote' => 'IDR',
            'rate' => round((float) $rate, 2),
            'updated_at' => isset($payload['time_last_update_utc'])
                ? date(DATE_ATOM, strtotime((string) $payload['time_last_update_utc']))
                : now()->toIso8601String(),
            'source' => 'open.er-api.com',
        ];
    }

    /**
     * @return array{base: string, quote: string, rate: float, updated_at: string|null, source: string}
     */
    private function fromCurrencyApi(): array
    {
        $payload = $this->client()
            ->get('https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/usd.json')
            ->throw()
            ->json();

        $rate = $payload['usd']['idr'] ?? null;
        if (! is_numeric($rate) || (float) $rate <= 0) {
            throw new RuntimeException('Kurs USD ke IDR tidak tersedia.');
        }

        return [
            'base' => 'USD',
            'quote' => 'IDR',
            'rate' => round((float) $rate, 2),
            'updated_at' => isset($payload['date']) ? $payload['date'].'T00:00:00+00:00' : now()->toIso8601String(),
            'source' => 'currency-api',
        ];
    }

    private function client()
    {
        return Http::connectTimeout(3)
            ->timeout(8)
            ->retry([200, 500], 0, function (Throwable $exception) {
                return $exception instanceof ConnectionException
                    || ($exception instanceof RequestException && ($exception->response->serverError() || $exception->response->status() === 429));
            });
    }
}
