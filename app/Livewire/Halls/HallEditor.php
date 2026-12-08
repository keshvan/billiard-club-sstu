<?php

namespace App\Livewire\Halls;

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\Hall;
use Livewire\Component;

class HallEditor extends Component
{
    use AuthorizesAdmin;

    public Hall $hall;
    public array $layout = ['outline' => [], 'objects' => []];
    public array $availableTables = [];
    public ?int $selectedTableId = null;

    public function mount(Hall $hall): void
    {
        $this->authorizeAdmin();
        $this->hall = $hall;
        $this->layout = $hall->layout ?? [];

        $this->layout['outline'] ??= [
            ['x' => 40,  'y' => 40],
            ['x' => 760, 'y' => 40],
            ['x' => 760, 'y' => 460],
            ['x' => 40,  'y' => 460],
        ];
        $this->layout['objects'] ??= [];

        $this->availableTables = $hall->billiardTables()
            ->where('is_active', true)
            ->get(['id', 'name'])
            ->toArray();
    }


    public function addTableToCanvas(): void
    {
        $this->authorizeAdmin();

        if (!$this->selectedTableId) {
            $this->addError('selectedTableId', 'Выберите стол.');
            return;
        }

        $exists = collect($this->layout['objects'])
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
            'id'       => 'table_' . $this->selectedTableId,
            'type'     => 'table',
            'table_id' => (int) $this->selectedTableId,
            'x'        => 80,
            'y'        => 80,
            'width'    => 90,
            'height'   => 50,
            'rotation' => 0,
        ];

        $this->selectedTableId = null;
        $this->resetErrorBag();
        $this->dispatch('layout-updated');
    }

    public function addBarToCanvas(): void
    {
        $this->authorizeAdmin();

        if (collect($this->layout['objects'])->where('type', 'bar')->isNotEmpty()) {
            $this->addError('layout', 'Бар уже размещён на карте.');
            return;
        }

        $this->layout['objects'][] = [
            'id'       => 'bar_1',
            'type'     => 'bar',
            'x'        => 300,
            'y'        => 50,
            'width'    => 140,
            'height'   => 60,
            'rotation' => 0,
        ];

        $this->resetErrorBag();
        $this->dispatch('layout-updated');
    }

    public function updateObject(string $objectId, float $x, float $y, float $width, float $height, float $rotation): void
    {
        $this->authorizeAdmin();

        foreach ($this->layout['objects'] as &$object) {
            if ($object['id'] === $objectId) {
                $object['x']        = round($x, 1);
                $object['y']        = round($y, 1);
                $object['width']    = round(max(20, $width), 1);
                $object['height']   = round(max(20, $height), 1);
                $object['rotation'] = round($rotation, 1);
                break;
            }
        }
        unset($object);

        $this->dispatch('layout-updated');
    }

    public function removeObject(string $objectId): void
    {
        $this->authorizeAdmin();

        $this->layout['objects'] = array_values(
            array_filter($this->layout['objects'], fn ($o) => $o['id'] !== $objectId)
        );

        $this->resetErrorBag();
        $this->dispatch('layout-updated');
    }


    public function updateOutlineVertex(int $index, float $x, float $y): void
    {
        $this->authorizeAdmin();
        if (!isset($this->layout['outline'][$index])) return;
        $this->layout['outline'][$index] = ['x' => round($x, 1), 'y' => round($y, 1)];
        $this->dispatch('layout-updated');
    }

    public function addOutlineVertex(int $afterIndex, float $x, float $y): void
    {
        $this->authorizeAdmin();
        $outline = $this->layout['outline'] ?? [];
        if (!isset($outline[$afterIndex])) return;

        array_splice($outline, $afterIndex + 1, 0, [['x' => round($x, 1), 'y' => round($y, 1)]]);
        $this->layout['outline'] = $outline;
        $this->dispatch('layout-updated');
    }

    public function removeOutlineVertex(int $index): void
    {
        $this->authorizeAdmin();
        $outline = $this->layout['outline'] ?? [];

        if (count($outline) <= 3) {
            $this->addError('layout', 'У зала должно остаться минимум 3 точки.');
            return;
        }

        array_splice($outline, $index, 1);
        $this->layout['outline'] = array_values($outline);
        $this->resetErrorBag();
        $this->dispatch('layout-updated');
    }

    public function resetOutline(): void
    {
        $this->authorizeAdmin();
        $this->layout['outline'] = [
            ['x' => 40,  'y' => 40],
            ['x' => 760, 'y' => 40],
            ['x' => 760, 'y' => 460],
            ['x' => 40,  'y' => 460],
        ];
        $this->dispatch('layout-updated');
    }

    public function clearLayout(): void
    {
        $this->authorizeAdmin();
        $this->layout = ['outline' => [], 'objects' => []];
        $this->resetErrorBag();
        $this->dispatch('layout-updated');
    }


    public function save(): void
    {
        $this->authorizeAdmin();
        $this->validate();

        $tableIds = collect($this->layout['objects'] ?? [])
            ->where('type', 'table')
            ->pluck('table_id')
            ->filter();

        if ($tableIds->count() !== $tableIds->unique()->count()) {
            $this->addError('layout', 'Один и тот же стол не может быть размещён дважды.');
            return;
        }

        $hallTableIds = $this->hall->billiardTables()->pluck('id');
        foreach ($tableIds as $id) {
            if (!$hallTableIds->contains($id)) {
                $this->addError('layout', "Стол #{$id} не принадлежит этому залу.");
                return;
            }
        }

        $this->hall->update(['layout' => $this->layout]);
        session()->flash('success', 'Планировка зала сохранена.');
    }

    protected function rules(): array
    {
        return [
            'layout'                        => ['required', 'array'],
            'layout.objects'                => ['present', 'array'],
            'layout.objects.*.id'           => ['required', 'string', 'max:100'],
            'layout.objects.*.type'         => ['required', 'string', 'in:table,bar'],
            'layout.objects.*.x'            => ['required', 'numeric'],
            'layout.objects.*.y'            => ['required', 'numeric'],
            'layout.objects.*.width'        => ['required', 'numeric', 'min:10'],
            'layout.objects.*.height'       => ['required', 'numeric', 'min:10'],
            'layout.objects.*.rotation'     => ['nullable', 'numeric'],
            'layout.objects.*.table_id'     => ['nullable', 'integer', 'exists:billiard_tables,id'],
            'layout.outline'                => ['nullable', 'array'],
            'layout.outline.*.x'            => ['required_with:layout.outline', 'numeric'],
            'layout.outline.*.y'            => ['required_with:layout.outline', 'numeric'],
        ];
    }

    public function render()
    {
        return view('livewire.halls.hall-editor');
    }
}