<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->rename('Будни', 'Ежедневно');
    }

    public function down(): void
    {
        $this->rename('Ежедневно', 'Будни');
    }

    private function rename(string $from, string $to): void
    {
        foreach ([
            ['день', '10:00', '18:00', 800],
            ['вечер', '18:00', '23:00', 1200],
        ] as [$period, $start, $end, $price]) {
            DB::table('tariffs')
                ->whereIn('hall_id', DB::table('halls')->select('id')->where('name', 'Основной зал'))
                ->whereIn('game_type_id', DB::table('game_types')->select('id')->where('name', 'Русский бильярд'))
                ->whereNull('day_of_week')
                ->where('name', "$from — $period")
                ->whereIn('start_time', [$start, "$start:00"])
                ->whereIn('end_time', [$end, "$end:00"])
                ->where('price_per_hour', $price)
                ->update(['name' => "$to — $period"]);
        }
    }
};
