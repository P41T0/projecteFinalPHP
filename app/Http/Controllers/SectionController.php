<?php

namespace App\Http\Controllers;

use App\Http\Requests\SectionRequest;
use App\Models\Section;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Session;

class SectionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $seccio = Section::all();

        return view('sections.select', ['seccions' => $seccio]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->authorizeAdmin();

        return view('sections.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SectionRequest $request): RedirectResponse
    {
        $this->authorizeAdmin();

        /** @var array{nom: string, nomEs: string, nomEn: string, descripcio: string, descripcioEs: string, descripcioEn: string} $validated */
        $validated = $request->validated();
        $seccio = new Section;
        $seccio->name_ca = $validated['nom'];
        $seccio->name_es = $validated['nomEs'];
        $seccio->name_en = $validated['nomEn'];
        $seccio->description_ca = $validated['descripcio'];
        $seccio->description_es = $validated['descripcioEs'];
        $seccio->description_en = $validated['descripcioEn'];
        // New sections remain hidden until an administrator publishes them.
        $seccio->is_visible = false;
        $seccio->save();
        Session::flash('message', __('admin.section_saved'));

        return redirect()->route('seccions.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Section $seccio): void {}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Section $seccio): View
    {
        $this->authorizeAdmin();

        return View(
            'sections.edit',
            ['seccio' => $seccio]
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SectionRequest $request, Section $seccio): RedirectResponse
    {
        $this->authorizeAdmin();

        /** @var array{nom: string, nomEs: string, nomEn: string, descripcio: string, descripcioEs: string, descripcioEn: string} $validated */
        $validated = $request->validated();

        $seccio->name_ca = $validated['nom'];
        $seccio->name_es = $validated['nomEs'];
        $seccio->name_en = $validated['nomEn'];
        $seccio->description_ca = $validated['descripcio'];
        $seccio->description_es = $validated['descripcioEs'];
        $seccio->description_en = $validated['descripcioEn'];
        $seccio->is_visible = $request->boolean('mostraSec');
        $seccio->save();
        Session::flash('message', __('admin.section_saved'));

        return redirect()->route('seccions.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Section $seccio): void
    {
        $this->authorizeAdmin();
    }
}
