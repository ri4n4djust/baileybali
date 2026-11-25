<?php

namespace App\Services;

use App\Models\CurrencyExchangeRate;
use InvalidArgumentException;
use LogicException;

class CurrencyConverter
{
    public function rate(): int
    {
        return (int) CurrencyExchangeRate::query()
            ->where(CurrencyExchangeRate::USD_TO_IDR)
            ->firstOrFail()
            ->rate;
    }

    /**
     * @return array<string, int|float>
     */
    public function rates(): array
    {
        $rates = CurrencyExchangeRate::query()
            ->where('base_currency', 'USD')
            ->get(['quote_currency', 'rate'])
            ->mapWithKeys(fn (CurrencyExchangeRate $exchangeRate): array => [
                $exchangeRate->quote_currency => $exchangeRate->quote_currency === 'IDR'
                    ? (int) $exchangeRate->rate
                    : (float) $exchangeRate->rate,
            ])
            ->all();

        $missingCurrencies = array_diff(['IDR', 'AUD', 'SGD'], array_keys($rates));

        if ($missingCurrencies !== []) {
            throw new LogicException('Missing USD exchange rates for: '.implode(', ', $missingCurrencies));
        }

        return $rates;
    }

    public function toMinorUnits(string|int|float $amount): int
    {
        if (! is_numeric($amount) || (float) $amount < 0) {
            throw new InvalidArgumentException('USD amounts must be non-negative numeric values.');
        }

        return (int) round((float) $amount * 100, 0, PHP_ROUND_HALF_UP);
    }

    public function fromMinorUnits(int $amount): string
    {
        if ($amount < 0) {
            throw new InvalidArgumentException('USD amounts must be non-negative.');
        }

        return sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
    }

    public function toIdr(string|int|float $amount, ?int $rate = null): int
    {
        $idrThousands = intdiv(
            ($this->toMinorUnits($amount) * ($rate ?? $this->rate())) + 99999,
            100000,
        );

        return $idrThousands * 1000;
    }
}
