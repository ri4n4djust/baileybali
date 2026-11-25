<?php

namespace App\Http\Controllers;

use App\Services\BookableProductCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ProductCatalogController extends Controller
{
    public function index(BookableProductCatalog $catalog): View
    {
        return view('catalog.index', [
            'products' => $catalog->activeProducts(),
        ]);
    }

    public function show(string $type, string $slug, BookableProductCatalog $catalog): View|RedirectResponse
    {
        if ($type === 'transfer') {
            return redirect()->route('transfers.index');
        }

        $product = $catalog->findActive($type, $slug);

        return view('catalog.show', [
            'product' => $catalog->present($product, $type),
        ]);
    }
}
