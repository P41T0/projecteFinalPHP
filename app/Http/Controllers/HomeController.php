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
            'productes' => fn ($query) => $query->where('is_visible', true),
        ]);

        return view('home', compact('seccions'));
    }

    public function showProducte(Product $producte): View
    {
        return view('products.detail', compact('producte'));
    }

    public function contacte(): View
    {
        return view('contact');
    }
}
