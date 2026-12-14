<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('halls', fn (Blueprint $table) => $table->boolean('has_bar')->default(false));

        DB::table('halls')->whereNotNull('layout')->select('id', 'layout')->chunkById(100, function ($halls) {
            foreach ($halls as $hall) {
                $layout = json_decode($hall->layout, true);
                if (collect($layout['objects'] ?? [])->contains('type', 'bar')) {
                    DB::table('halls')->where('id', $hall->id)->update(['has_bar' => true]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('halls', fn (Blueprint $table) => $table->dropColumn('has_bar'));
    }
};
