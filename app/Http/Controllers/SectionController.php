<?php

namespace App\Http\Controllers;

use App\Http\Requests\SectionRequest;
use App\Models\Section;
use App\Support\HiddenCartProducts;
use App\Support\StorefrontCatalogCache;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class SectionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $section = Section::all();

        return view('sections.select', ['sections' => $section]);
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

        /** @var array{name_ca: string, name_es: string, name_en: string, description_ca: string, description_es: string, description_en: string} $validated */
        $validated = $request->validated();
        $section = new Section;
        $section->name_ca = $validated['name_ca'];
        $section->name_es = $validated['name_es'];
        $section->name_en = $validated['name_en'];
        $section->description_ca = $validated['description_ca'];
        $section->description_es = $validated['description_es'];
        $section->description_en = $validated['description_en'];
        // New sections remain hidden until an administrator publishes them.
        $section->is_visible = false;
        $section->save();
        StorefrontCatalogCache::invalidate();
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
            ['section' => $section]
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SectionRequest $request, Section $section): RedirectResponse
    {
        $this->authorizeAdmin();

        /** @var array{name_ca: string, name_es: string, name_en: string, description_ca: string, description_es: string, description_en: string} $validated */
        $validated = $request->validated();

        $visible = $request->boolean('is_visible');
        DB::transaction(function () use ($section, $validated, $visible): void {
            $section = Section::query()->whereKey($section->getKey())->lockForUpdate()->firstOrFail();
            $section->name_ca = $validated['name_ca'];
            $section->name_es = $validated['name_es'];
            $section->name_en = $validated['name_en'];
            $section->description_ca = $validated['description_ca'];
            $section->description_es = $validated['description_es'];
            $section->description_en = $validated['description_en'];
            $section->is_visible = $visible;
            $section->save();

            if (! $section->is_visible) {
                HiddenCartProducts::removeSection($section);
            }
        }, 3);
        StorefrontCatalogCache::invalidate();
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
