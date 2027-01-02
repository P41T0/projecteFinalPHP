<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\Section;
use App\Support\CatalogRules;
use App\Support\HiddenCartProducts;
use App\Support\StorefrontCatalogCache;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Locked;
use Livewire\Component;

class SectionForm extends Component
{
    use AuthorizesAdmin;

    #[Locked]
    public ?string $sectionId = null;

    // Untyped so that a malformed payload reaches validation instead of failing on assignment.
    public mixed $name_ca = '';

    public mixed $name_es = '';

    public mixed $name_en = '';

    public mixed $description_ca = '';

    public mixed $description_es = '';

    public mixed $description_en = '';

    public bool $is_visible = false;

    public function mount(?Section $section = null): void
    {
        if ($section === null || ! $section->exists) {
            return;
        }

        $this->sectionId = (string) $section->id;
        $this->fill($section->only([
            'name_ca', 'name_es', 'name_en', 'description_ca', 'description_es', 'description_en',
        ]));
        $this->is_visible = (bool) $section->is_visible;
    }

    public function save(): void
    {
        /** @var array{name_ca: string, name_es: string, name_en: string, description_ca: string, description_es: string, description_en: string} $validated */
        $validated = $this->validate(CatalogRules::translations());

        DB::transaction(function () use ($validated): void {
            $section = $this->sectionId === null
                ? new Section
                : Section::query()->whereKey($this->sectionId)->lockForUpdate()->firstOrFail();
            $section->name_ca = $validated['name_ca'];
            $section->name_es = $validated['name_es'];
            $section->name_en = $validated['name_en'];
            $section->description_ca = $validated['description_ca'];
            $section->description_es = $validated['description_es'];
            $section->description_en = $validated['description_en'];
            // New sections remain hidden until an administrator publishes them.
            $section->is_visible = $this->sectionId !== null && $this->is_visible;
            $section->save();

            if ($this->sectionId !== null && ! $section->is_visible) {
                HiddenCartProducts::removeSection($section);
            }
        }, 3);

        StorefrontCatalogCache::invalidate();
        Session::flash('message', __('admin.section_saved'));
        $this->redirectRoute('sections.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.admin.section-form');
    }
}
