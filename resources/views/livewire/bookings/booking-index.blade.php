<div class="page-shell">
    <div class="mb-7">
        <h1 class="page-title mt-2">Бронирования</h1>
    </div>

    @if (session('success'))
        <div role="status" class="ui-alert-success mb-5">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div role="alert" class="ui-alert-error mb-5">{{ session('error') }}</div>
    @endif

    <section class="surface-pad mb-6">
        <h2 class="catalog-title">Посещения за {{ $day->format('d.m.Y') }}</h2>
        <dl class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div><dt class="text-sm">Пришли</dt><dd class="text-xl font-semibold">{{ $arrived }}</dd></div>
            <div><dt class="text-sm">Не пришли</dt><dd class="text-xl font-semibold">{{ $noShow }}</dd></div>
            <div><dt class="text-sm">Без отметки</dt><dd class="text-xl font-semibold">{{ $unmarked }}</dd></div>
            <div><dt class="text-sm">Доля неявок среди отмеченных</dt>
                <dd class="text-xl font-semibold">{{ $arrived + $noShow > 0 ? number_format($noShow * 100 / ($arrived + $noShow), 1, ',', ' ') . '%' : '—' }}</dd>
            </div>
        </dl>
    </section>

    <div class="mb-6 flex flex-wrap items-end gap-3">
        <div>
            <label for="booking-code" class="ui-label">Код заявки</label>
            <input id="booking-code" type="search" wire:model.live.debounce.300ms="bookingCode"
                   placeholder="Код" autocomplete="off" class="ui-input">
        </div>
        <div>
            <label for="booking-date" class="ui-label">Дата игры</label>
            <input id="booking-date" type="date" wire:model.live="visitDate" class="ui-input" @disabled($searchingByCode)>
        </div>
        <button type="button" wire:click="showToday" class="ui-button-secondary">Брони на сегодня</button>
        <label for="booking-status" class="sr-only">Фильтр по статусу</label>
        <select id="booking-status" wire:model.live="status" class="ui-input w-full sm:max-w-xs" @disabled($searchingByCode)>
            <option value="">Все статусы</option>
            <option value="pending">Ожидает подтверждения</option>
            <option value="confirmed">Подтверждена</option>
            <option value="cancelled">Отменена</option>
            <option value="rejected">Отклонена</option>
            <option value="expired">Истекла</option>
            <option value="completed">Завершена</option>
        </select>
        <label for="booking-hall" class="sr-only">Фильтр по залу</label>
        <select id="booking-hall" wire:model.live="hallId" class="ui-input w-full sm:max-w-xs">
            <option value="">Все залы</option>
            @foreach ($halls as $hall)
                <option value="{{ $hall->id }}">{{ $hall->name }}</option>
            @endforeach
        </select>
        <button type="button" wire:click="resetFilters" class="ui-button-secondary">Сбросить фильтры</button>
        <p class="self-center text-sm text-[#78827A]">Найдено {{ $bookings->total() }}</p>
    </div>

    <div class="space-y-4">
        @forelse ($bookings as $booking)
            @php
                $contactPhone = $booking->guest_phone ?: $booking->user?->phone;
                $contactEmail = $booking->guest_email ?: $booking->user?->email;
                $tracksAttendance = in_array($booking->status->value, ['confirmed', 'completed'], true);
                $hasGuestAccess = $booking->hasGuestAccess();
                $statusStyles = match ($booking->status->value) {
                    'pending' => 'bg-[#FFF5E5] text-[#805A1B]',
                    'confirmed', 'completed' => 'bg-[#EAF3EE] text-[#176B4D]',
                    'cancelled', 'rejected', 'expired' => 'bg-[#FBECEC] text-[#A33F3F]',
                    default => 'bg-[#F2F4F1] text-[#526057]',
                };
            @endphp

            <article wire:key="booking-{{ $booking->id }}" class="surface-pad">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="catalog-kicker">Заявка {{ $booking->referenceCode() }}</p>
                        <h2 class="catalog-title mt-1">{{ $booking->guest_name ?: $booking->user?->name ?: 'Гость' }}</h2>
                        <p class="mt-1 text-sm text-[#78827A]">
                            Создана {{ $booking->created_at?->format('d.m.Y в H:i') }}
                        </p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-medium {{ $statusStyles }}">
                        {{ $booking->status->label() }}
                    </span>
                </div>

                <div class="mt-5 grid gap-4 border-t border-[#E3E8E2] pt-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-[#78827A]">Время игры</p>
                        <p class="mt-1 font-medium text-[#17211B]">
                            {{ $booking->starts_at->format('d.m.Y') }}
                        </p>
                        <p class="text-sm text-[#526057]">
                            {{ $booking->starts_at->format('H:i') }}–{{ $booking->ends_at->format('H:i') }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-[#78827A]">Стол</p>
                        <p class="mt-1 font-medium text-[#17211B]">{{ $booking->billiardTable?->name ?? 'Стол не указан' }}</p>
                        <p class="text-sm text-[#526057]">
                            {{ $booking->billiardTable?->hall?->name ?? 'Зал не указан' }}
                            @if ($booking->billiardTable?->gameType)
                                · {{ $booking->billiardTable->gameType->name }}
                            @endif
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-[#78827A]">Контакты</p>
                        @if ($contactPhone)
                            <p class="mt-1 text-sm text-[#17211B]">{{ $contactPhone }}</p>
                        @endif
                        @if ($contactEmail)
                            <p class="mt-1 break-all text-sm text-[#526057]">{{ $contactEmail }}</p>
                        @endif
                        @if (! $contactPhone && ! $contactEmail)
                            <p class="mt-1 text-sm text-[#78827A]">Контакты не указаны</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-[#78827A]">Стоимость</p>
                        <p class="mt-1 text-lg font-semibold text-[#17211B]">
                            {{ number_format((float) $booking->total_price, 2, ',', ' ') }} ₽
                        </p>
                    </div>
                </div>
                @include('livewire.bookings.bar-order')

                @if ($booking->comment)
                    <div class="mt-4 rounded-lg bg-[#F7F8F5] px-4 py-3">
                        <p class="text-xs font-medium uppercase tracking-wide text-[#78827A]">Комментарий гостя</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-[#526057]">{{ $booking->comment }}</p>
                    </div>
                @endif

                @if ($tracksAttendance)
                    <div class="mt-4 border-t border-[#E3E8E2] pt-4">
                        <p class="text-sm">Посещение · {{ $booking->attendance_status->label() }}
                            @if ($booking->checked_in_at)
                                {{ $booking->checked_in_at->format('d.m.Y в H:i') }}
                            @endif
                        </p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @if ($booking->starts_at->lt(today()->addDay()) && $booking->attendance_status !== \App\Enums\AttendanceStatus::Arrived)
                                <button type="button" wire:click="markAttendance({{ $booking->id }}, 'arrived')" wire:loading.attr="disabled"
                                        class="ui-button-secondary">Пришёл</button>
                            @endif
                            @if ($booking->starts_at->lte(now()) && $booking->attendance_status !== \App\Enums\AttendanceStatus::NoShow)
                                <button type="button" wire:click="markAttendance({{ $booking->id }}, 'no_show')" wire:loading.attr="disabled"
                                        class="ui-button-secondary">Не пришёл</button>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($booking->status->value === 'pending' || $hasGuestAccess)
                    <div class="mt-5 flex flex-wrap gap-2 border-t border-[#E3E8E2] pt-4">
                        @if ($booking->status->value === 'pending')
                            <button type="button" wire:click="approve({{ $booking->id }})" wire:loading.attr="disabled" wire:target="approve({{ $booking->id }})" class="ui-button-primary disabled:cursor-wait disabled:opacity-60">
                                Подтвердить
                            </button>
                            <button type="button" wire:click="reject({{ $booking->id }})" wire:loading.attr="disabled" wire:target="reject({{ $booking->id }})" class="ui-button-danger disabled:cursor-wait disabled:opacity-60">
                                Отклонить
                            </button>
                        @endif
                        @if ($hasGuestAccess)
                            <button type="button" wire:click="revokeGuestLink({{ $booking->id }})"
                                    wire:confirm="Отозвать гостевую ссылку? Гость потеряет доступ к странице брони."
                                    wire:loading.attr="disabled" wire:target="revokeGuestLink({{ $booking->id }})"
                                    class="ui-button-secondary">
                                Отозвать гостевую ссылку
                            </button>
                        @endif
                    </div>
                @endif
            </article>
        @empty
            <div class="surface-pad text-center">
                <p class="font-medium text-[#17211B]">{{ $searchingByCode ? 'Заявка с таким кодом не найдена' : 'Бронирования не найдены' }}</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $bookings->links() }}</div>
</div>
