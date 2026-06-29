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
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('payment_status', ['pending', 'approved', 'rejected'])
                ->default('pending')
                ->after('payment_method');
            $table->string('assigned_to')->nullable()->after('proof_image');
            $table->enum('delivery_status', ['pending', 'assigned', 'in_transit', 'delivered'])
                ->default('pending')
                ->after('assigned_to');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['payment_status', 'assigned_to', 'delivery_status']);
        });
    }
};
