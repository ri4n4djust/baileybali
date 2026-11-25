@props(['amount', 'rate' => null])

@php
    $currencyConverter = app(\App\Services\CurrencyConverter::class);
    $exchangeRate = $rate ?? $currencyConverter->rate();
    $formattedAmount = number_format((float) $amount, 2, '.', ',');
    $amountInUsd = number_format((float) $amount, 2, '.', '');
    $amountInIdr = $currencyConverter->toIdr($amount, (int) $exchangeRate);
@endphp

<span {{ $attributes->merge([
    'data-currency-price' => '',
    'data-price-usd' => $amountInUsd,
    'data-price-idr' => $amountInIdr,
]) }}>IDR {{ number_format($amountInIdr, 0, '.', ',') }}</span>