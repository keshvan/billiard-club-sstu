<?php

namespace App\Livewire\Bar;

use App\Models\BarItem;
use Closure;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class BarIndex extends Component
{
    use WithPagination;
    public function render()
    {
        $items = BarItem::orderBy('name')->paginate(12);
        return view('livewire.bar.bar-index', compact('items'));
    }
}
