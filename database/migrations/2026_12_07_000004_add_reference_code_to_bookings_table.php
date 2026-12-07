<?php

use App\Models\Booking;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('reference_code', 13)->nullable()->unique();
        });

        DB::table('bookings')->whereNull('reference_code')->select('id')->chunkById(500, function ($bookings): void {
            foreach ($bookings as $booking) {
                do {
                    $code = Booking::generateReferenceCode();
                } while (DB::table('bookings')->where('reference_code', $code)->exists());

                DB::table('bookings')->where('id', $booking->id)->update(['reference_code' => $code]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropUnique(['reference_code']);
            $table->dropColumn('reference_code');
        });
    }
};
