<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\StorefrontCatalogCache;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $sections = StorefrontCatalogCache::get();

        return view('home', compact('sections'));
    }

    public function showProduct(Product $product): View
    {
        return view('products.detail', ['product' => $product]);
    }

    public function contact(): View
    {
        return view('contact');
    }
}
