<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProducteRequest;
use App\Models\Botiga;
use App\Models\Producte;
use App\Models\Seccio;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Session;
use RuntimeException;

class ProducteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $producte = Producte::all();

        return view('productes.selProducte', ['productes' => $producte]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->authorizeAdmin();

        return view('productes.create', ['seccions' => Seccio::all()]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ProducteRequest $request): RedirectResponse
    {
        $this->authorizeAdmin();

        /** @var array{nom: string, nomEs: string, nomEn: string, descripcio: string, descripcioEs: string, descripcioEn: string, imatge?: UploadedFile|null, preu: int|float|string, seccio: string} $validated */
        $validated = $request->validated();
        $producte = new Producte;
        $producte->nom = $validated['nom'];
        $producte->nom_es = $validated['nomEs'];
        $producte->nom_en = $validated['nomEn'];
        $producte->descripcio = $validated['descripcio'];
        $producte->descripcio_es = $validated['descripcioEs'];
        $producte->descripcio_en = $validated['descripcioEn'];
        $producte->seccio_id = $validated['seccio'];
        $image = $validated['imatge'] ?? null;
        if ($image instanceof UploadedFile) {
            $producte->foto = $this->storeImage($image);
        }
        $producte->preu_unitari = (float) $validated['preu'];
        $producte->mostra_prod = false;
        $producte->save();
        // New products remain hidden and start with zero stock in every store.
        $botigues = Botiga::all();
        foreach ($botigues as $botiga) {
            $producte->botiga()->attach($botiga->id, ['quantitat' => 0]);
        }

        $producte->save();

        Session::flash('message', __('admin.product_saved'));

        return redirect()->route('productes.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Producte $producte): void {}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Producte $producte): View
    {
        $this->authorizeAdmin();

        return View(
            'productes.edit',
            ['producte' => $producte, 'seccions' => Seccio::all()]
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ProducteRequest $request, Producte $producte): RedirectResponse
    {
        $this->authorizeAdmin();

        /** @var array{nom: string, nomEs: string, nomEn: string, descripcio: string, descripcioEs: string, descripcioEn: string, imatge?: UploadedFile|null, preu: int|float|string, seccio: string} $validated */
        $validated = $request->validated();

        $producte->nom = $validated['nom'];
        $producte->nom_es = $validated['nomEs'];
        $producte->nom_en = $validated['nomEn'];
        $producte->descripcio = $validated['descripcio'];
        $producte->descripcio_es = $validated['descripcioEs'];
        $producte->descripcio_en = $validated['descripcioEn'];
        $producte->seccio_id = $validated['seccio'];
        $image = $validated['imatge'] ?? null;
        if ($image instanceof UploadedFile) {
            $producte->foto = $this->storeImage($image);
        }
        $producte->preu_unitari = (float) $validated['preu'];
        $producte->mostra_prod = $request->boolean('mostraProd');
        $producte->save();
        Session::flash('message', __('admin.product_saved'));

        return redirect()->route('productes.index');
    }

    private function storeImage(UploadedFile $image): string
    {
        // Store the original upload unchanged; validation does not re-encode or sanitize it.
        $path = $image->store('', 'public');

        if ($path === false) {
            throw new RuntimeException('Unable to store the product image.');
        }

        return $path;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Producte $producte): void
    {
        $this->authorizeAdmin();
    }
}
