<?php

namespace App\Http\Controllers;

use App\Services\ExchangeRateService;
use Throwable;

class ExchangeRateController extends Controller
{
    public function __invoke(ExchangeRateService $exchangeRates)
    {
        try {
            return response()->json($exchangeRates->usdToIdr());
        } catch (Throwable) {
            return response()->json([
                'message' => 'Kurs dolar ke rupiah sedang tidak tersedia.',
            ], 503);
        }
    }
}
