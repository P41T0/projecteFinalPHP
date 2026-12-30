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
        $section = Section::all();

        return view('sections.select', ['seccions' => $section]);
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
        $section = new Section;
        $section->name_ca = $validated['nom'];
        $section->name_es = $validated['nomEs'];
        $section->name_en = $validated['nomEn'];
        $section->description_ca = $validated['descripcio'];
        $section->description_es = $validated['descripcioEs'];
        $section->description_en = $validated['descripcioEn'];
        // New sections remain hidden until an administrator publishes them.
        $section->is_visible = false;
        $section->save();
        Session::flash('message', __('admin.section_saved'));

        return redirect()->route('sections.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Section $section): void {}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Section $section): View
    {
        $this->authorizeAdmin();

        return View(
            'sections.edit',
            ['seccio' => $section]
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SectionRequest $request, Section $section): RedirectResponse
    {
        $this->authorizeAdmin();

        /** @var array{nom: string, nomEs: string, nomEn: string, descripcio: string, descripcioEs: string, descripcioEn: string} $validated */
        $validated = $request->validated();

        $section->name_ca = $validated['nom'];
        $section->name_es = $validated['nomEs'];
        $section->name_en = $validated['nomEn'];
        $section->description_ca = $validated['descripcio'];
        $section->description_es = $validated['descripcioEs'];
        $section->description_en = $validated['descripcioEn'];
        $section->is_visible = $request->boolean('mostraSec');
        $section->save();
        Session::flash('message', __('admin.section_saved'));

        return redirect()->route('sections.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Section $section): void
    {
        $this->authorizeAdmin();
    }
}
