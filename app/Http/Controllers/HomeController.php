<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Section;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $seccions = Section::all();
        // Eager-load visible products to avoid a query for each visible section.
        $seccions->where('is_visible', true)->load([
            'products' => fn ($query) => $query->where('is_visible', true),
        ]);

        return view('home', compact('seccions'));
    }

    public function showProduct(Product $product): View
    {
        return view('products.detail', ['producte' => $product]);
    }

    public function contact(): View
    {
        return view('contact');
    }
}
