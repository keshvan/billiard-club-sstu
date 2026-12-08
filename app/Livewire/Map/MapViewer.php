<?php

namespace App\Livewire\Map;

use App\Models\Hall;
use Livewire\Component;

class MapViewer extends Component
{
    public ?int $selectedHallId = null;
    public ?int $selectedTableId = null;

    public array $halls = [];
    public array $tables = [];

    public function mount(): void
    {
        $halls = Hall::with(['billiardTables' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get();

        $this->halls = $halls->map(fn (Hall $h) => [
            'id'     => $h->id,
            'name'   => $h->name,
            'layout' => $h->layout ?? ['outline' => [], 'objects' => []],
        ])->values()->all();

        $this->tables = $halls->flatMap(fn (Hall $h) =>
            $h->billiardTables->map(fn ($t) => [
                'id'          => $t->id,
                'hall_id'     => $t->hall_id,
                'name'        => $t->name,
                'number'      => $t->id,
                'game_type'   => $t->gameType?->name ?? '—',
                'description' => $t->description ?? 'Стол для игры в бильярд.',
            ])
        )->keyBy('id')->all();

        $firstWithLayout = collect($this->halls)->firstWhere(fn ($h) => !empty($h['layout']['objects']));
        $this->selectedHallId = $firstWithLayout['id'] ?? ($this->halls[0]['id'] ?? null);
    }

    public function selectHall(int $hallId): void
    {
        $this->selectedHallId = $hallId;
        $this->selectedTableId = null;
        $this->dispatch('map-hall-changed');
    }

    public function selectTable(int $tableId): void
    {
        if (!isset($this->tables[$tableId])) return;
        if ((int) $this->tables[$tableId]['hall_id'] !== (int) $this->selectedHallId) return;

        $this->selectedTableId = $tableId;
    }

    public function clearSelection(): void
    {
        $this->selectedTableId = null;
    }

    public function render()
    {
        $hall = collect($this->halls)->firstWhere('id', $this->selectedHallId);
        $table = $this->selectedTableId ? ($this->tables[$this->selectedTableId] ?? null) : null;

        $hallHasMap = $hall
            && !empty($hall['layout']['outline'])
            && count($hall['layout']['outline']) >= 3;

        $hallTables = $hall
            ? collect($this->tables)->where('hall_id', $hall['id'])->values()->all()
            : [];

        return view('livewire.map.map-viewer', compact('hall', 'table', 'hallHasMap', 'hallTables'));
    }
}