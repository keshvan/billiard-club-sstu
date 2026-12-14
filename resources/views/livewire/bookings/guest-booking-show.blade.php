<div class="page-shell" wire:poll.30s.visible>
    <div class="mb-7">
        <h1 class="page-title">Бронирование {{ $booking->referenceCode() }}</h1>
        <p class="page-description">
            Сохраните адрес этой страницы, чтобы проверить статус заявки.
            Ссылка доступна до {{ $linkExpiryLabel }}.
        </p>
    </div>

    @if (session()->has('success'))
        <div class="ui-alert-success mb-5 max-w-3xl" role="status">{{ session('success') }}</div>
    @endif

    <dl class="surface-pad grid max-w-3xl gap-5 sm:grid-cols-2">
        <div>
            <dt class="ui-label">Статус</dt>
            <dd>{{ $status->label() }}</dd>
        </div>
        <div>
            <dt class="ui-label">Зал</dt>
            <dd>{{ $booking->billiardTable->hall->name }}</dd>
        </div>
        <div>
            <dt class="ui-label">Стол</dt>
            <dd>{{ $booking->billiardTable->name }} · {{ $booking->billiardTable->gameType->name }}</dd>
        </div>
        <div>
            <dt class="ui-label">Начало игры</dt>
            <dd>{{ $booking->starts_at->format('d.m.Y в H:i') }}</dd>
        </div>
        <div>
            <dt class="ui-label">Окончание игры</dt>
            <dd>{{ $booking->ends_at->format('d.m.Y в H:i') }}</dd>
        </div>
        <div>
            <dt class="ui-label">Стоимость</dt>
            <dd>{{ number_format((float) $booking->total_price, 2, ',', ' ') }} ₽</dd>
        </div>
    </dl>
    @include('livewire.bookings.bar-order')
</div>
