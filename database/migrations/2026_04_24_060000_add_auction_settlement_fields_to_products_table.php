<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('auction_winner_id')
                ->nullable()
                ->after('auction_end_time')
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('auction_processed_at')
                ->nullable()
                ->after('auction_winner_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('auction_winner_id');
            $table->dropColumn('auction_processed_at');
        });
    }
};
