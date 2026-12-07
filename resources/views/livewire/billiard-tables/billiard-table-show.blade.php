<div class="page-shell">
    <a href="{{ route('billiard-tables.index') }}" wire:navigate class="ui-link text-sm">← Все столы</a>
    <section class="surface-pad mt-5 max-w-3xl">
        <div class="flex flex-wrap items-center gap-3">
            <p class="catalog-kicker">{{ $billiardTable->gameType->name }}</p>
            <span class="rounded-full px-3 py-1 text-xs font-medium {{ $billiardTable->is_active ? 'bg-[#EAF3EE] text-[#176B4D]' : 'bg-[#F7F8F5] text-[#78827A]' }}">{{ $billiardTable->is_active ? 'Доступен' : 'Сейчас недоступен' }}</span>
        </div>
        <h1 class="page-title mt-3">{{ $billiardTable->name }}</h1>
        <p class="mt-3 text-sm text-[#78827A]">Зал: <a href="{{ route('halls.show', $billiardTable->hall) }}" wire:navigate class="ui-link">{{ $billiardTable->hall->name }}</a></p>
        <dl class="mt-6 grid gap-5 border-t border-[#E3E8E2] pt-5 sm:grid-cols-2">
            <div>
                <dt class="ui-label">Текущая бронь</dt>
                @if ($current)
                    <dd>{{ $current->guest_name ?: $current->user?->name ?: 'Гость' }}</dd>
                    <dd class="text-sm text-[#526057]">
                        До {{ $current->ends_at->format('d.m.Y в H:i') }} · {{ $current->attendance_status->label() }}
                    </dd>
                @else
                    <dd>Подтверждённой брони сейчас нет</dd>
                @endif
            </div>
            <div>
                <dt class="ui-label">Следующая подтверждённая бронь</dt>
                @if ($next)
                    <dd>{{ $next->guest_name ?: $next->user?->name ?: 'Гость' }}</dd>
                    <dd class="text-sm text-[#526057]">{{ $next->starts_at->format('d.m.Y в H:i') }}</dd>
                @else
                    <dd>Пока нет</dd>
                @endif
            </div>
        </dl>
    </section>
</div>
