<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class TableSchedule
{
    private Collection $tariffs;
    private Collection $bookings;

    public function __construct(int $hallId, Collection $tables, Carbon $start, private int $hours)
    {
        $this->tariffs = BookingPrice::tariffs($hallId)->groupBy('game_type_id');
        $day = $start->copy()->startOfDay();
        $this->bookings = Booking::query()
            ->whereIn('billiard_table_id', $tables->pluck('id'))
            ->overlapping($day, $day->copy()->addDay()->addHours($hours))
            ->where(fn ($query) => $query->where('status', BookingStatus::Confirmed)
                ->orWhere(fn ($query) => $query->where('starts_at', '>', now())
                    ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))))
            ->get(['billiard_table_id', 'starts_at', 'ends_at'])
            ->groupBy('billiard_table_id');
    }

    public function interval(BilliardTable $table, Carbon $start): array
    {
        if ($start->lessThanOrEqualTo(now())) {
            return ['label' => 'Время прошло', 'price' => null];
        }

        $end = $start->copy()->addHours($this->hours);
        foreach ($this->bookings->get($table->id, []) as $booking) {
            if ($booking->starts_at < $end && $booking->ends_at > $start) {
                return ['label' => 'Занят', 'price' => null];
            }
        }

        $price = BookingPrice::forInterval($this->tariffs->get($table->game_type_id, collect()), $start, $end);

        return ['label' => $price === null ? 'Нет тарифа' : 'Свободен', 'price' => $price];
    }

    public function slots(BilliardTable $table, Carbon $start): array
    {
        $slots = [];
        $time = $start->copy()->startOfDay();
        for ($i = 0; $i < 48; $i++, $time->addMinutes(30)) {
            $interval = $this->interval($table, $time);
            if ($interval['price'] !== null || $interval['label'] === 'Занят') {
                $slots[$time->format('H:i')] = $interval;
            }
        }

        return $slots;
    }
}
