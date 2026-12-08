<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();
        $this->redirect('/', navigate: true);
    }
}; ?>

<nav x-data="{ open: false }" class="border-b border-[#E3E8E2] bg-white">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-8">
            <a href="/" wire:navigate class="flex items-center gap-3 text-[#17211B]" aria-label="Бильярдный клуб — главная">
                <x-application-logo class="h-9 w-9 fill-current text-[#176B4D]" />
                <span class="hidden text-sm font-semibold sm:inline">Бильярдный клуб</span>
            </a>

            <div class="hidden items-center gap-6 text-sm md:flex">
                <a href="{{ route('map') }}" wire:navigate
                   class="{{ request()->routeIs('map') ? 'font-medium text-[#176B4D]' : 'text-[#526057]' }} hover:text-[#176B4D]">
                    Карта
                </a>
                <a href="{{ route('tariffs.index') }}" wire:navigate
                   class="{{ request()->routeIs('tariffs.*') ? 'font-medium text-[#176B4D]' : 'text-[#526057]' }} hover:text-[#176B4D]">
                    Тарифы
                </a>
                <a href="{{ route('bar.index') }}" wire:navigate
                   class="{{ request()->routeIs('bar.*') ? 'font-medium text-[#176B4D]' : 'text-[#526057]' }} hover:text-[#176B4D]">
                    Бар
                </a>
            </div>
        </div>

        <div class="hidden items-center gap-3 md:flex">
            <a href="{{ route('booking.form') }}" wire:navigate class="ui-button-primary">Забронировать</a>

            @auth
                <x-dropdown align="right" width="56">
                    <x-slot name="trigger">
                        <button class="rounded-lg px-3 py-2 text-sm font-medium text-[#526057] hover:bg-[#F7F8F5] hover:text-[#17211B] focus:outline-none focus:ring-2 focus:ring-[#176B4D]">
                            {{ auth()->user()->name }}
                            <span class="ms-1 text-[#78827A]">⌄</span>
                        </button>
                    </x-slot>
                    <x-slot name="content">
                        <x-dropdown-link :href="route('my-bookings.index')" wire:navigate>Мои бронирования</x-dropdown-link>
                        <x-dropdown-link :href="route('profile')" wire:navigate>Профиль</x-dropdown-link>

                        @if (auth()->user()->isAdmin())
                            <div class="my-1 border-t border-[#E3E8E2]"></div>
                            <div class="px-4 py-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-[#78827A]">
                                Администрирование
                            </div>
                            <x-dropdown-link :href="route('bookings.index')" wire:navigate>Заявки</x-dropdown-link>
                            <x-dropdown-link :href="route('halls.index')" wire:navigate>Залы</x-dropdown-link>
                            <x-dropdown-link :href="route('billiard-tables.index')" wire:navigate>Столы</x-dropdown-link>
                            <x-dropdown-link :href="route('tariffs.index')" wire:navigate>Тарифы</x-dropdown-link>
                            {{-- TODO: страница управления баром
                            <x-dropdown-link :href="route('admin.bar.index')" wire:navigate>Бар</x-dropdown-link>
                            --}}
                        @endif

                        <div class="my-1 border-t border-[#E3E8E2]"></div>
                        <button wire:click="logout" class="w-full text-start">
                            <x-dropdown-link>Выйти</x-dropdown-link>
                        </button>
                    </x-slot>
                </x-dropdown>
            @else
                <a href="{{ route('login') }}" wire:navigate class="text-sm font-medium text-[#526057] hover:text-[#17211B]">Войти</a>
                <a href="{{ route('register') }}" wire:navigate class="ui-button-secondary">Регистрация</a>
            @endauth
        </div>

        <button @click="open = !open" class="rounded-lg p-2 text-[#526057] hover:bg-[#F7F8F5] focus:outline-none focus:ring-2 focus:ring-[#176B4D] md:hidden" aria-label="Открыть меню">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 6h16M4 12h16M4 18h16" /></svg>
        </button>
    </div>

    <div x-show="open" x-cloak class="border-t border-[#E3E8E2] px-4 py-4 md:hidden">
        <div class="flex flex-col gap-3 text-sm">
            <a href="{{ route('map') }}" wire:navigate class="text-[#526057]">Карта</a>
            <a href="{{ route('tariffs.index') }}" wire:navigate class="text-[#526057]">Тарифы</a>
            <a href="{{ route('bar.index') }}" wire:navigate class="text-[#526057]">Бар</a>
            <a href="{{ route('booking.form') }}" wire:navigate class="ui-button-primary mt-1">Забронировать</a>

            @auth
                <a href="{{ route('my-bookings.index') }}" wire:navigate class="text-[#526057]">Мои бронирования</a>
                <a href="{{ route('profile') }}" wire:navigate class="text-[#526057]">Профиль · {{ auth()->user()->name }}</a>

                @if (auth()->user()->isAdmin())
                    <div class="mt-2 text-[11px] font-semibold uppercase tracking-[0.12em] text-[#78827A]">Администрирование</div>
                    <a href="{{ route('bookings.index') }}" wire:navigate class="text-[#526057]">Заявки</a>
                    <a href="{{ route('halls.index') }}" wire:navigate class="text-[#526057]">Залы</a>
                    <a href="{{ route('billiard-tables.index') }}" wire:navigate class="text-[#526057]">Столы</a>
                    <a href="{{ route('tariffs.index') }}" wire:navigate class="text-[#526057]">Тарифы</a>
                @endif

                <button wire:click="logout" class="mt-1 text-left text-[#526057]">Выйти</button>
            @else
                <a href="{{ route('login') }}" wire:navigate class="text-[#526057]">Войти</a>
                <a href="{{ route('register') }}" wire:navigate class="text-[#526057]">Регистрация</a>
            @endauth
        </div>
    </div>
</nav>