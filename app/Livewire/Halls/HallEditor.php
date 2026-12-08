<?php

namespace App\Livewire\Halls;

use App\Livewire\Concerns\AuthorizesAdmin;
use Closure;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use App\Models\Hall;

class HallEditor extends Component
{
    use AuthorizesAdmin;
    public Hall $hall;
    public $layout = ['objects' => []];
    public $availableTables = [];
    public string $newObjectType = 'table';
    public ?int $selectedTableId = null;
    
    public function mount(Hall $hall): void
    {
        $this->authorizeAdmin();
        $this->hall = $hall;
        $this->layout = $hall->layout ?? ['objects' =>[]];
        $this->availableTables = $hall->billiardTables()->get()->toArray();
    }
    
    public function addTableToCanvas(): void
    {
        $this->authorizeAdmin();

        if (!$this->selectedTableId) {
            $this->addError('selectedTableId', 'Выберите стол.');
            return;
        }

        $exists = collect($this->layout['objects'] ?? [])
            ->where('type', 'table')
            ->where('table_id', (int) $this->selectedTableId)
            ->isNotEmpty();

        if ($exists) {
            $this->addError('selectedTableId', 'Этот стол уже размещён на карте.');
            return;
        }

        $table = collect($this->availableTables)->firstWhere('id', (int) $this->selectedTableId);
        if (!$table) {
            $this->addError('selectedTableId', 'Стол не найден.');
            return;
        }

        $this->layout['objects'][] = [
            'id'        => 'table_' . $this->selectedTableId,
            'type'      => 'table',
            'table_id'  => (int) $this->selectedTableId,
            'x'         => 50,
            'y'         => 50,
            'width'     => 80,
            'height'    => 40,
            'rotation'  => 0,
        ];

        $this->selectedTableId = null;
        $this->dispatch('layout-updated');
    }

    public function addBarToCanvas(): void
    {
        $this->authorizeAdmin();

        $hasBar = collect($this->layout['objects'] ?? [])
            ->where('type', 'bar')
            ->isNotEmpty();

        if ($hasBar) {
            $this->addError('layout', 'Бар уже размещён на карте.');
            return;
        }

        $this->layout['objects'][] = [
            'id'       => 'bar_1',
            'type'     => 'bar',
            'x'        => 300,
            'y'        => 50,
            'width'    => 120,
            'height'   => 60,
            'rotation' => 0,
        ];

        $this->dispatch('layout-updated');
    }

    public function removeObject(string $objectId): void
    {
        $this->authorizeAdmin();

        $this->layout['objects'] = array_values(
            array_filter($this->layout['objects'], fn ($o) => $o['id'] !== $objectId)
        );

        $this->dispatch('layout-updated');
    }
    public function updateObject(string $objectId, float $x, float $y, float $width, float $height, float $rotation): void
    {
        $this->authorizeAdmin();
        foreach ($this->layout['objects'] as &$object) {
            if ($object['id'] === $objectId) {
                $object['x'] = $x;
                $object['y'] = $y;
                $object['width'] = $width; 
                $object['height'] = $height;
                $object['rotation'] = $rotation;
                break;
            }
        }
    }
    protected function rules(): array
    {
        return [
            'layout' => ['required', 'array'],
            'layout.objects' => ['present', 'array'],

            'layout.objects.*.id' => ['required', 'string', 'max:100'],
            'layout.objects.*.type' => ['required', 'string', 'in:table,bar'],
            'layout.objects.*.x' => ['required', 'numeric'],
            'layout.objects.*.y' => ['required', 'numeric'],
            'layout.objects.*.width' => ['required', 'numeric', 'min:10'],
            'layout.objects.*.height' => ['required', 'numeric', 'min:10'],
            'layout.objects.*.rotation' => ['nullable', 'numeric'],

            'layout.objects.*.table_id' => ['nullable', 'integer', 'exists:billiard_tables,id'],
        ];
    }
    public function save(): void
    {
        $this->authorizeAdmin();
        $this->validate();
        $this->hall->update(['layout' => $this->layout]);
        session()->flash('success', 'Планировка сохранена');
    }
    public function render(): View|Closure|string
    {
        return view('components.hall-editor');
    }
}
