<?php

namespace App\Http\Controllers;

use App\Models\ReviewRequest;
use App\Services\CurrencyConverter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewRequestController extends Controller
{
    public function show(ReviewRequest $reviewRequest, CurrencyConverter $currencyConverter): View|RedirectResponse
    {
        if ($reviewRequest->isExpired()) {
            return redirect()->route('catalog.index');
        }

        $reviewRequest->load('order');
        $currencyRates = $currencyConverter->rates();

        return view('reviews.show', [
            'reviewRequest' => $reviewRequest,
            'order' => $reviewRequest->order,
            'currencyRates' => $currencyRates,
            'usdIdrRate' => $currencyRates['IDR'],
        ]);
    }

    public function submit(Request $request, ReviewRequest $reviewRequest): RedirectResponse
    {
        if ($reviewRequest->isExpired()) {
            return back()->withErrors(['review' => 'This review link has expired.']);
        }

        if ($reviewRequest->isSubmitted()) {
            return back()->withErrors(['review' => 'This review link has already been used.']);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $reviewRequest->update([
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'submitted_at' => now(),
        ]);

        return back()->with('review_submitted', true);
    }
}
