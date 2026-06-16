<?php

namespace Tests\Unit\Services;

use App\Services\ExchangeRateService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExchangeRateServiceTest extends TestCase
{
    private ExchangeRateService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ExchangeRateService();
    }

    public function test_returns_rate_1_for_eur_to_eur(): void
    {
        $result = $this->service->getRateFromEur('EUR');
        $this->assertEquals(1.0, $result['rate']);
    }

    public function test_fetches_real_rate_from_api(): void
    {
        Http::fake([
            'api.exchangerate-api.com/*' => Http::response([
                'rates' => ['BRL' => 5.42],
            ], 200),
        ]);

        $result = $this->service->getRateFromEur('BRL');

        $this->assertEquals(5.42, $result['rate']);
        $this->assertEquals('exchangerate-api.com', $result['source']);
    }

    public function test_throws_exception_for_unsupported_currency(): void
    {
        Http::fake([
            'api.exchangerate-api.com/*' => Http::response(['rates' => []], 200),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->service->getRateFromEur('XYZ');
    }

    public function test_converts_amount_to_eur_correctly(): void
    {
        $result = $this->service->convertToEur(100.0, 5.0);
        $this->assertEquals(20.0, $result);
    }
}
