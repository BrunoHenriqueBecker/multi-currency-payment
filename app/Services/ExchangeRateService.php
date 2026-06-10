<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExchangeRateService
{
    /**
     * The base URL for the exchange rate API.
     */
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('exchange_rate.base_url', 'https://api.exchangerate-api.com/v4/latest');
    }

    /**
     * Get the exchange rate from a given currency to EUR.
     *
     * @param string $fromCurrency The source currency code (e.g., 'USD', 'BRL')
     * @return array{rate: float, source: string, timestamp: string}
     *
     * @throws \Exception
     */
    public function getRate(string $fromCurrency): array
    {
        $fromCurrency = strtoupper($fromCurrency);

        // If the currency is already EUR, rate is 1
        if ($fromCurrency === 'EUR') {
            return [
                'rate' => 1.0,
                'source' => 'fixed',
                'timestamp' => now()->toIso8601String(),
            ];
        }

        try {
            $response = Http::timeout(10)->get("{$this->baseUrl}/EUR");

            if ($response->failed()) {
                throw new \Exception('Failed to fetch exchange rate from external API.');
            }

            $data = $response->json();

            if (!isset($data['rates'][$fromCurrency])) {
                throw new \Exception("Currency code '{$fromCurrency}' is not supported by the exchange rate provider.");
            }

            // The API returns EUR -> X rate, we need X -> EUR
            // If 1 EUR = X units of fromCurrency, then 1 fromCurrency = 1/X EUR
            $eurToLocal = $data['rates'][$fromCurrency];
            $localToEur = 1 / $eurToLocal;

            return [
                'rate' => $localToEur,
                'source' => 'api.exchangerate-api.com',
                'timestamp' => now()->toIso8601String(),
            ];
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('Exchange rate API connection failed: ' . $e->getMessage());
            throw new \Exception('Unable to connect to exchange rate service. Please try again later.');
        }
    }

    /**
     * Convert an amount from a given currency to EUR.
     *
     * @param float $amount
     * @param string $fromCurrency
     * @return array{amount_in_eur: float, rate: float, source: string, timestamp: string}
     *
     * @throws \Exception
     */
    public function convertToEur(float $amount, string $fromCurrency): array
    {
        $rateData = $this->getRate($fromCurrency);

        return [
            'amount_in_eur' => round($amount * $rateData['rate'], 2),
            'rate' => $rateData['rate'],
            'source' => $rateData['source'],
            'timestamp' => $rateData['timestamp'],
        ];
    }
}
