<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dateTime('guest_access_revoked_at')->nullable();
        });

        DB::table('bookings')->whereNull('user_id')->whereNotNull('guest_email')
            ->whereNull('guest_access_token_hash')
            ->update(['guest_access_revoked_at' => now()]);

        DB::table('bookings')->whereNotNull('guest_access_token_hash')
            ->update(['guest_access_token_hash' => null]);
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn('guest_access_revoked_at');
        });
    }
};
