<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class StoreIndex extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $search = trim($this->search);

        return view('livewire.admin.store-index', [
            'stores' => Store::query()
                ->when($search !== '', fn ($query) => $query->whereLike('town', '%'.addcslashes($search, '%_\\').'%'))
                ->orderBy('town')->orderBy('id')
                ->paginate(30),
        ]);
    }
}
