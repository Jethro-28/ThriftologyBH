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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->decimal('total_amount', 10, 3);
            $table->enum('delivery_type', ['pickup', 'delivery'])->default('delivery');
            $table->enum('payment_method', ['cash', 'benefitpay'])->default('cash');
            $table->string('proof_image')->nullable();
            $table->enum('status', ['pending', 'paid', 'preparing', 'out_for_delivery', 'completed'])->default('pending');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
