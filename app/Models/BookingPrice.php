<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class BookingPrice
{
    public static function calculate(BilliardTable $table, Carbon $start, Carbon $end): ?float
    {
        return self::forInterval(self::tariffs($table->hall_id)->where('game_type_id', $table->game_type_id), $start, $end);
    }

    public static function tariffs(int $hallId): Collection
    {
        return Tariff::query()
            ->where('hall_id', $hallId)
            ->orderByRaw('CASE WHEN day_of_week IS NULL THEN 1 ELSE 0 END')
            ->orderBy('id')
            ->get();
    }

    public static function forInterval(Collection $tariffs, Carbon $start, Carbon $end): ?float
    {
        $boundaries = [$start->timestamp, $end->timestamp];
        $windows = [];

        foreach ($tariffs as $tariff) {
            for ($day = $start->copy()->startOfDay()->subDay(); $day->lessThanOrEqualTo($end); $day->addDay()) {
                if ($tariff->day_of_week !== null && $tariff->day_of_week->value !== $day->dayOfWeekIso) {
                    continue;
                }

                $from = $day->copy()->setTimeFromTimeString($tariff->start_time);
                $to = $day->copy()->setTimeFromTimeString($tariff->end_time);
                if ($to->lessThanOrEqualTo($from)) {
                    $to->addDay();
                }

                $fromTimestamp = max($from->timestamp, $start->timestamp);
                $toTimestamp = min($to->timestamp, $end->timestamp);
                if ($fromTimestamp >= $toTimestamp) {
                    continue;
                }

                $windows[] = [$fromTimestamp, $toTimestamp, (int) round((float) $tariff->price_per_hour * 100)];
                $boundaries[] = $fromTimestamp;
                $boundaries[] = $toTimestamp;
            }
        }

        $boundaries = array_values(array_unique($boundaries));
        sort($boundaries);
        $centSeconds = 0;

        for ($i = 1; $i < count($boundaries); $i++) {
            $from = $boundaries[$i - 1];
            $to = $boundaries[$i];
            foreach ($windows as [$windowStart, $windowEnd, $centsPerHour]) {
                if ($windowStart <= $from && $windowEnd >= $to) {
                    $centSeconds += ($to - $from) * $centsPerHour;
                    continue 2;
                }
            }

            return null;
        }

        return round($centSeconds / 3600) / 100;
    }
}
