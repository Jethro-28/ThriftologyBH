<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Clean up duplicate bids - keep only the latest bid for each user-product combination.
        $latestIds = DB::table('bids')
            ->selectRaw('MAX(id) as id')
            ->groupBy('user_id', 'product_id')
            ->pluck('id');

        if ($latestIds->isNotEmpty()) {
            DB::table('bids')->whereNotIn('id', $latestIds)->delete();
        }

        Schema::table('bids', function (Blueprint $table) {
            $table->unique(['user_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bids', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'product_id']);
        });
    }
};
