<?php

namespace App\Http\Controllers;

use App\Models\GuideArticle;
use App\Services\CurrencyConverter;
use Illuminate\Contracts\View\View;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class BaliNowController extends Controller
{
    public function index(CurrencyConverter $currencyConverter): View
    {
        $articles = GuideArticle::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12);
        $currencyRates = $currencyConverter->rates();

        return view('bali-now.index', [
            'articles' => $articles,
            'currencyRates' => $currencyRates,
            'usdIdrRate' => $currencyRates['IDR'],
        ]);
    }

    public function show(GuideArticle $article, CurrencyConverter $currencyConverter): View
    {
        abort_unless(
            $article->is_published
                && ($article->published_at === null || $article->published_at->lte(now())),
            404,
        );

        $bodyHtml = (new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowRelativeLinks()
                ->allowRelativeMedias()
        ))->sanitize($article->body);
        $currencyRates = $currencyConverter->rates();

        return view('bali-now.show', [
            'article' => $article,
            'bodyHtml' => $bodyHtml,
            'currencyRates' => $currencyRates,
            'usdIdrRate' => $currencyRates['IDR'],
        ]);
    }
}
