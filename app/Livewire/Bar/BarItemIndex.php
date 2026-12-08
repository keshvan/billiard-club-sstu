<?php

namespace App\Livewire\Bar;

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\BarItem;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class BarItemIndex extends Component
{
    use AuthorizesAdmin;
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;
    public ?int $editingId = null;
    public ?int $deletingId = null;

    public string $name = '';
    public ?string $description = null;
    public string $price = '';
    public $image = null;
    public ?string $existingImage = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    protected function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price'       => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'image'       => ['nullable', 'image', 'max:4096'], // 4 MB
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name'        => 'название',
            'description' => 'описание',
            'price'       => 'цена',
            'image'       => 'изображение',
        ];
    }

    public function create(): void
    {
        $this->authorizeAdmin();
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(BarItem $item): void
    {
        $this->authorizeAdmin();
        $this->resetForm();
        $this->editingId     = $item->id;
        $this->name          = $item->name;
        $this->description   = $item->description;
        $this->price         = (string) $item->price;
        $this->existingImage = $item->image_path;
        $this->showModal     = true;
    }

    public function save(): void
    {
        $this->authorizeAdmin();
        $data = $this->validate();

        if ($this->image) {
            $data['image_path'] = $this->image->store('bar', 'public');
        }
        unset($data['image']);

        if ($this->editingId) {
            $item = BarItem::findOrFail($this->editingId);

            // если загрузили новое фото — удалить старое
            if (isset($data['image_path']) && $item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }

            $item->update($data);
            session()->flash('success', 'Позиция обновлена.');
        } else {
            BarItem::create($data);
            session()->flash('success', 'Позиция добавлена.');
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function removeImage(): void
    {
        $this->authorizeAdmin();
        if ($this->existingImage) {
            Storage::disk('public')->delete($this->existingImage);
            BarItem::whereKey($this->editingId)->update(['image_path' => null]);
            $this->existingImage = null;
        }
        $this->image = null;
    }

    public function confirmDelete(int $id): void
    {
        $this->authorizeAdmin();
        $this->deletingId = $id;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
    }

    public function delete(): void
    {
        $this->authorizeAdmin();
        $item = $this->deletingId ? BarItem::find($this->deletingId) : null;

        if ($item) {
            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }
            $item->delete();
            session()->flash('success', 'Позиция удалена.');
        }

        $this->deletingId = null;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(['name', 'description', 'price', 'image', 'editingId', 'existingImage']);
        $this->resetValidation();
    }

    public function render()
    {
        $items = BarItem::query()
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.bar.bar-item-index', compact('items'));
    }
}