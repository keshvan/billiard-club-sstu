<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ], [
                'current_password.required' => 'Введите текущий пароль.',
                'current_password.string' => 'Введите текущий пароль текстом.',
                'current_password.current_password' => 'Текущий пароль введён неверно.',
                'password.required' => 'Введите новый пароль.',
                'password.string' => 'Введите новый пароль текстом.',
                'password.confirmed' => 'Введённые пароли не совпадают.',
                'password.min' => 'Пароль должен содержать не менее :min символов.',
                'password.password.mixed' => 'Добавьте в пароль заглавные и строчные буквы.',
                'password.password.letters' => 'Добавьте в пароль хотя бы одну букву.',
                'password.password.symbols' => 'Добавьте в пароль хотя бы один специальный символ.',
                'password.password.numbers' => 'Добавьте в пароль хотя бы одну цифру.',
                'password.password.uncompromised' => 'Этот пароль обнаружен в утечке данных. Выберите другой.',
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            Смена пароля
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            Используйте длинный, случайно сгенерированный пароль.
        </p>
    </header>

    <form wire:submit="updatePassword" class="mt-6 space-y-6">
        <div>
            <x-input-label for="update_password_current_password" value="Текущий пароль" />
            <x-text-input wire:model="current_password" id="update_password_current_password" name="current_password" type="password" class="mt-1 block w-full" autocomplete="current-password" />
            <x-input-error :messages="$errors->get('current_password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password" value="Новый пароль" />
            <x-text-input wire:model="password" id="update_password_password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" value="Повторите новый пароль" />
            <x-text-input wire:model="password_confirmation" id="update_password_password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>Сохранить</x-primary-button>

            <x-action-message class="me-3" on="password-updated">
                Пароль изменён.
            </x-action-message>
        </div>
    </form>
</section>
