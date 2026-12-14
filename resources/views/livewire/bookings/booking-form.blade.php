<div class="page-shell">
    <div class="mb-7">
        <h1 class="page-title mt-2">Забронировать стол</h1>
    </div>

    @if (session()->has('success'))
        <div class="ui-alert-success mb-5 max-w-3xl">{{ session('success') }}</div>
    @endif

    <form wire:submit="save" @class([
        'grid items-start gap-5 lg:gap-6',
        'lg:grid-cols-[minmax(0,1.8fr)_minmax(340px,1fr)]' => $menu !== null,
        'max-w-3xl' => $menu === null,
    ])>
        <div @class(['surface-pad min-w-0', 'max-lg:contents' => $menu !== null])>
            <div @class(['min-w-0', 'max-lg:rounded-xl max-lg:border max-lg:border-[#E3E8E2] max-lg:bg-white max-lg:p-5' => $menu !== null])>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-3">
                        <label class="ui-label">Зал</label>
                        <select wire:model.live="hallId" class="ui-input w-full">
                            <option value="">Выберите зал</option>
                            @foreach ($halls as $hall)
                                <option value="{{ $hall->id }}">{{ $hall->name }}</option>
                            @endforeach
                        </select>
                        @error('hallId') <p class="mt-1.5 text-sm text-[#A33F3F]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="ui-label">Дата</label>
                        <input type="date" wire:model.live="bookingDate" min="{{ now()->format('Y-m-d') }}" class="ui-input w-full">
                        @error('bookingDate') <p class="mt-1.5 text-sm text-[#A33F3F]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="ui-label">Время начала</label>
                        <input type="time" wire:model.live="startTime" class="ui-input w-full">
                        @error('startTime') <p class="mt-1.5 text-sm text-[#A33F3F]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="ui-label">Длительность</label>
                        <select wire:model.live.number="durationHours" class="ui-input w-full">
                            @for ($hours = 1; $hours <= 8; $hours++)
                                <option value="{{ $hours }}">{{ $hours }} ч</option>
                            @endfor
                        </select>
                        @error('durationHours') <p class="mt-1.5 text-sm text-[#A33F3F]">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if ($hallId)
                    <section wire:poll.visible.30s class="mt-6 border-t border-[#E3E8E2] pt-5">
                        <h2 class="font-semibold">Столы @if ($end) · {{ $startTime }}–{{ $end->format('H:i') }}{{ $end->format('Y-m-d') !== $bookingDate ? ' (+1 день)' : '' }} @endif</h2>
                        <div class="mt-3 grid gap-2 sm:grid-cols-2">
                            @forelse ($tables as $table)
                                @php($state = $availability[$table->id] ?? ['price' => null, 'label' => 'Укажите время'])
                                <button type="button" wire:key="table-{{ $table->id }}" wire:click="$set('tableId', {{ $table->id }})"
                                        aria-pressed="{{ $tableId === $table->id ? 'true' : 'false' }}"
                                        class="flex items-center justify-between gap-2 rounded-lg border p-3 text-left text-sm {{ $tableId === $table->id ? 'border-[#176B4D] ring-1 ring-[#176B4D]' : 'border-[#E3E8E2] hover:border-[#176B4D]' }}">
                                    <span><strong>{{ $table->name }}</strong><span class="block text-xs text-[#526057]">{{ $table->gameType?->name }}</span></span>
                                    <span @class(['text-right text-xs font-semibold', 'text-[#176B4D]' => $state['price'] !== null, 'text-[#A33F3F]' => $state['label'] === 'Занят'])>
                                        {{ $state['label'] }}
                                        @if ($state['price'] !== null)
                                            <span class="block">{{ number_format($state['price'], 2, ',', ' ') }} ₽</span>
                                        @endif
                                    </span>
                                </button>
                            @empty
                                <p class="text-sm">В зале нет доступных столов.</p>
                            @endforelse
                        </div>
                        @error('tableId') <p class="mt-2 text-sm text-[#A33F3F]">{{ $message }}</p> @enderror

                        @if ($tableId && $end)
                            <h3 class="mt-5 text-sm font-semibold">Начало игры · {{ $tables->firstWhere('id', $tableId)?->name }} · {{ $durationHours }} ч</h3>
                            <div class="mt-3 grid grid-cols-4 gap-2 sm:grid-cols-8">
                                @forelse ($slots as $time => $slot)
                                    <button type="button" wire:key="slot-{{ $tableId }}-{{ $time }}" wire:click="$set('startTime', '{{ $time }}')"
                                            aria-label="{{ $time }} · {{ $slot['label'] }}" aria-pressed="{{ $startTime === $time ? 'true' : 'false' }}"
                                            @disabled($slot['price'] === null)
                                            @class(['rounded-md py-2 text-sm font-medium', 'bg-red-50 text-[#A33F3F] line-through' => $slot['price'] === null,
                                                'bg-[#176B4D] text-white' => $slot['price'] !== null && $startTime === $time,
                                                'bg-[#EAF3EE] text-[#176B4D] hover:ring-1' => $slot['price'] !== null && $startTime !== $time])>
                                        {{ $time }}
                                    </button>
                                @empty
                                    <p class="col-span-full text-sm">Нет вариантов с шагом 30 минут. Измените дату или длительность.</p>
                                @endforelse
                            </div>
                        @endif
                    </section>
                @endif
            </div>
            <div @class(['order-last min-w-0', 'max-lg:rounded-xl max-lg:border max-lg:border-[#E3E8E2] max-lg:bg-white max-lg:p-5' => $menu !== null])>
                @error('order') <p class="mt-2 text-sm text-[#A33F3F]">{{ $message }}</p> @enderror

                @guest
                    <fieldset class="mt-6 border-t border-[#E3E8E2] pt-5">
                        <legend class="pr-3 font-semibold text-[#17211B]">Контактные данные</legend>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="booking-guest-name" class="ui-label">Имя</label>
                                <input id="booking-guest-name" name="guest_name" type="text" wire:model="guest_name"
                                       autocomplete="name" maxlength="255" required class="ui-input w-full">
                                @error('guest_name') <p class="mt-1.5 text-sm text-[#A33F3F]">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="booking-guest-phone" class="ui-label">Телефон</label>
                                <input id="booking-guest-phone" name="guest_phone" type="tel" wire:model="guest_phone"
                                       autocomplete="tel" maxlength="32" required class="ui-input w-full">
                                @error('guest_phone') <p class="mt-1.5 text-sm text-[#A33F3F]">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="booking-guest-email" class="ui-label">Email</label>
                                <input id="booking-guest-email" name="guest_email" type="email" wire:model="guest_email"
                                       autocomplete="email" maxlength="255" required class="ui-input w-full">
                                @error('guest_email') <p class="mt-1.5 text-sm text-[#A33F3F]">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </fieldset>
                @endguest

                @if ($totalPrice !== null)
                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-[#EAF3EE] px-4 py-4">
                        <span class="text-sm font-medium text-[#526057]">Итого
                            @if ($order)
                                <span class="block text-xs">Стол {{ number_format($totalPrice - $barTotal, 2, ',', ' ') }} ₽ · Бар {{ number_format($barTotal, 2, ',', ' ') }} ₽</span>
                            @endif
                        </span>
                        <strong class="text-xl font-semibold text-[#176B4D]">{{ number_format($totalPrice, 2, ',', ' ') }} ₽</strong>
                    </div>
                @endif

                <div class="mt-6 border-t border-[#E3E8E2] pt-5">
                    <button type="submit" @disabled($totalPrice === null) class="ui-button-primary disabled:opacity-50 w-full sm:w-auto">Подтвердить бронирование</button>
                </div>
            </div>
        </div>

        @if ($menu !== null)
            <aside class="surface-pad min-w-0 lg:col-start-2 lg:row-start-1" wire:key="bar-{{ $hallId }}">
                @if ($menu->isEmpty())
                    <section wire:key="empty-menu-{{ $hallId }}">
                        <h2 class="font-semibold">Предзаказ из бара</h2>
                        <p class="mt-1 text-sm text-[#526057]">В меню пока нет напитков и блюд.</p>
                    </section>
                @else
                    <details open wire:key="menu-{{ $hallId }}" wire:ignore.self>
                        <summary class="cursor-pointer font-semibold">Предзаказ из бара · {{ number_format($barTotal, 2, ',', ' ') }} ₽</summary>
                        <div class="mt-3 max-h-80 divide-y overflow-y-auto">
                            @foreach ($menu as $item)
                                @php($count = $order[$item->id]['quantity'] ?? 0)
                                <div wire:key="item-{{ $item->id }}" class="flex items-center justify-between gap-3 py-3 text-sm">
                                    <div class="min-w-0 break-words">
                                        <strong>{{ $item->name }}</strong> · {{ number_format($item->price, 2, ',', ' ') }} ₽
                                        <p class="text-xs text-[#526057]">{{ $item->description }}</p>
                                    </div>
                                    <div class="flex shrink-0 items-center">
                                        <button type="button" aria-label="Убрать {{ $item->name }}" wire:click="changeQuantity({{ $item->id }}, -1)" @disabled(!$count) class="h-9 w-9 rounded-lg border disabled:opacity-40">−</button>
                                        <span class="w-8 text-center">{{ $count }}</span>
                                        <button type="button" aria-label="Добавить {{ $item->name }}" wire:click="changeQuantity({{ $item->id }}, 1)" @disabled($count >= 99) class="h-9 w-9 rounded-lg bg-[#EAF3EE] text-[#176B4D] disabled:opacity-40">+</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endif
                @if ($order)
                    <div class="mt-4 border-t border-[#E3E8E2] pt-4 space-y-1 text-sm text-[#526057]" aria-live="polite">
                        @foreach ($order as $line)
                            <div class="flex justify-between gap-2">
                                <span>{{ $line['name'] }} × {{ $line['quantity'] }}</span>
                                <span>{{ number_format($line['quantity'] * $line['unit_cents'] / 100, 2, ',', ' ') }} ₽</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </aside>
        @endif
    </form>
</div>
