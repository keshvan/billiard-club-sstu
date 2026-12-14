<?php

namespace App\Livewire\Forms;

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\Hall;
use Illuminate\Validation\Rule;
use Livewire\Form;

class HallForm extends Form
{
    use AuthorizesAdmin;

    public ?Hall $hall = null;

    public string $name = '';

    public ?string $description = null;

    public bool $has_bar = false;

    protected function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('halls', 'name')->ignore($this->hall?->id),
            ],
            'has_bar' => ['boolean'],
            'description' => ['nullable', 'string'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => 'название',
            'description' => 'описание',
        ];
    }

    public function setHall(Hall $hall): void
    {
        $this->hall = $hall;
        $this->has_bar = (bool) $hall->has_bar;
        $this->name = $hall->name;
        $this->description = $hall->description;
    }

    public function save(): void
    {
        $this->authorizeAdmin();
        $data = $this->validate();
        $data['description'] = $data['description'] ?: null; // '' -> null

        if ($this->hall) {
            $this->hall->update($data);
        } else {
            Hall::create($data);
        }

        $this->reset();
    }
}
