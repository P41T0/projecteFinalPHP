<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\Section;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class SectionIndex extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    public function render(): View
    {
        return view('livewire.admin.section-index', [
            'sections' => Section::query()
                ->withCount('products')
                ->orderBy('name_'.app()->getLocale())->orderBy('id')
                ->paginate(30),
        ]);
    }
}
