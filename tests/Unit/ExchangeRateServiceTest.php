<?php

namespace Tests\Unit;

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

    /**
     * Test EUR to EUR returns rate of 1.
     */
    public function test_eur_to_eur_returns_rate_of_one(): void
    {
        $result = $this->service->getRate('EUR');

        $this->assertEquals(1.0, $result['rate']);
        $this->assertEquals('fixed', $result['source']);
        $this->assertArrayHasKey('timestamp', $result);
    }

    /**
     * Test conversion from BRL to EUR with mocked API.
     */
    public function test_converts_brl_to_eur(): void
    {
        Http::fake([
            '*/EUR' => Http::response([
                'base' => 'EUR',
                'rates' => [
                    'BRL' => 5.88,
                    'USD' => 1.09,
                    'GBP' => 0.86,
                ],
            ], 200),
        ]);

        $result = $this->service->getRate('BRL');

        $this->assertEqualsWithDelta(1 / 5.88, $result['rate'], 0.0001);
        $this->assertEquals('api.exchangerate-api.com', $result['source']);
        $this->assertArrayHasKey('timestamp', $result);
    }

    /**
     * Test conversion calculation is correct.
     */
    public function test_convert_to_eur_calculation(): void
    {
        Http::fake([
            '*/EUR' => Http::response([
                'base' => 'EUR',
                'rates' => [
                    'USD' => 1.09,
                ],
            ], 200),
        ]);

        $result = $this->service->convertToEur(100.00, 'USD');

        $expectedAmount = round(100 * (1 / 1.09), 2);
        $this->assertEquals($expectedAmount, $result['amount_in_eur']);
        $this->assertEqualsWithDelta(1 / 1.09, $result['rate'], 0.0001);
    }

    /**
     * Test unsupported currency throws exception.
     */
    public function test_unsupported_currency_throws_exception(): void
    {
        Http::fake([
            '*/EUR' => Http::response([
                'base' => 'EUR',
                'rates' => [
                    'USD' => 1.09,
                ],
            ], 200),
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Currency code 'XYZ' is not supported");

        $this->service->getRate('XYZ');
    }

    /**
     * Test API failure throws exception.
     */
    public function test_api_failure_throws_exception(): void
    {
        Http::fake([
            '*/EUR' => Http::response(null, 500),
        ]);

        $this->expectException(\Exception::class);

        $this->service->getRate('USD');
    }

    /**
     * Test currency code is case insensitive.
     */
    public function test_currency_code_is_case_insensitive(): void
    {
        Http::fake([
            '*/EUR' => Http::response([
                'base' => 'EUR',
                'rates' => [
                    'USD' => 1.09,
                ],
            ], 200),
        ]);

        $result = $this->service->getRate('usd');

        $this->assertEqualsWithDelta(1 / 1.09, $result['rate'], 0.0001);
    }
}
