@if (!empty($booking->price_breakdown['bar']))
    <div class="mt-3 rounded-lg bg-[#EAF3EE] px-4 py-3 text-sm">
        <p class="font-semibold">Стол · {{ number_format($booking->price_breakdown['table'], 2, ',', ' ') }} ₽</p>
        <p class="mt-2 font-semibold">Заказ из бара</p>
        @foreach ($booking->price_breakdown['bar'] as $line)
            <div class="flex justify-between gap-3">
                <span>{{ $line['name'] }} × {{ $line['quantity'] }}</span>
                <span class="whitespace-nowrap">{{ number_format($line['quantity'] * $line['unit_cents'] / 100, 2, ',', ' ') }} ₽</span>
            </div>
        @endforeach
    </div>
@endif
