<?php

namespace App\Livewire\Halls;

use App\Models\Hall;
use Livewire\Component;

class HallViewer extends Component
{
    public Hall $hall;
    public array $layout = ['objects' => []];
    public array $tablesData = [];

    public function mount(Hall $hall): void
    {
        $this->hall = $hall;
        $this->layout = $hall->layout ?? ['objects' => []];
        $this->tablesData = $hall->billiardTables()
            ->where('is_active', true)
            ->get()
            ->keyBy('id')
            ->toArray();
    }

    public function selectTable(int $tableId): void
    {
        $table = $this->tablesData[$tableId] ?? null;
        if (!$table) return;

        $this->redirect(route('booking.form', ['table' => $tableId]));
    }

    public function render()
    {
        return view('livewire.halls.hall-viewer');
    }
}