<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ExchangeRateService
{
    private const BASE_URL = 'https://api.exchangerate-api.com/v4/latest/EUR';

    public function getRateFromEur(string $targetCurrency): array
    {
        if (strtoupper($targetCurrency) === 'EUR') {
            return [
                'rate'       => 1.0,
                'source'     => 'exchangerate-api.com',
                'fetched_at' => now(),
            ];
        }

        $response = Http::timeout(10)->get(self::BASE_URL);

        if (!$response->successful()) {
            throw new RuntimeException('Falha ao buscar taxa de câmbio: ' . $response->status());
        }

        $data = $response->json();
        $currency = strtoupper($targetCurrency);

        if (!isset($data['rates'][$currency])) {
            throw new RuntimeException("Moeda não suportada: {$currency}");
        }

        return [
            'rate'       => $data['rates'][$currency],
            'source'     => 'exchangerate-api.com',
            'fetched_at' => now(),
        ];
    }

    public function convertToEur(float $amount, float $rate): float
    {
        return round($amount / $rate, 2);
    }
}
