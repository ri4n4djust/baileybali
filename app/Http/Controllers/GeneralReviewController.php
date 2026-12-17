<?php

namespace App\Http\Controllers;

use App\Models\GeneralReview;
use App\Services\CurrencyConverter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GeneralReviewController extends Controller
{
    public function create(CurrencyConverter $currencyConverter): View
    {
        $currencyRates = $currencyConverter->rates();

        return view('reviews.show', [
            'reviewRequest' => null,
            'order' => null,
            'currencyRates' => $currencyRates,
            'usdIdrRate' => $currencyRates['IDR'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        GeneralReview::query()->create($validated);

        return redirect()->route('general-reviews.create')->with('review_submitted', true);
    }
}
