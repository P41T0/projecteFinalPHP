<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\Product;
use App\Models\Section;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ProductIndex extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $section = '';

    #[Url]
    public string $visibility = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'section', 'visibility'], true)) {
            $this->resetPage();
        }
    }

    public function render(): View
    {
        $name = 'name_'.app()->getLocale();
        $search = trim($this->search);

        $products = Product::query()
            ->with(['images', 'section'])
            ->when($search !== '', fn ($query) => $query->whereLike($name, '%'.addcslashes($search, '%_\\').'%'))
            ->when($this->section !== '', fn ($query) => $query->where('section_id', $this->section))
            ->when(
                in_array($this->visibility, ['visible', 'hidden'], true),
                fn ($query) => $query->where('is_visible', $this->visibility === 'visible'),
            )
            ->orderBy($name)->orderBy('id')
            ->paginate(30);

        return view('livewire.admin.product-index', [
            'products' => $products,
            'sections' => Section::query()->orderBy($name)->get(),
        ]);
    }
}
