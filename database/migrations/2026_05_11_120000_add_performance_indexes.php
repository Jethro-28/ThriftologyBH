<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index(['category', 'created_at'], 'products_category_created_at_index');
            $table->index(['category', 'auction_end_time', 'auction_processed_at'], 'products_auction_lookup_index');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['user_id', 'read'], 'notifications_user_read_index');
            $table->index(['user_id', 'created_at'], 'notifications_user_created_at_index');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['user_id', 'created_at'], 'orders_user_created_at_index');
            $table->index(['status', 'created_at'], 'orders_status_created_at_index');
            $table->index(['payment_status', 'created_at'], 'orders_payment_status_created_at_index');
            $table->index(['delivery_type', 'delivery_status', 'created_at'], 'orders_delivery_lookup_index');
        });

        Schema::table('bids', function (Blueprint $table) {
            $table->index(['product_id', 'amount', 'updated_at'], 'bids_product_amount_updated_at_index');
            $table->index(['user_id', 'created_at'], 'bids_user_created_at_index');
        });

        Schema::table('action_logs', function (Blueprint $table) {
            $table->index(['role', 'action_at'], 'action_logs_role_action_at_index');
            $table->index('action_at', 'action_logs_action_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('action_logs', function (Blueprint $table) {
            $table->dropIndex('action_logs_action_at_index');
            $table->dropIndex('action_logs_role_action_at_index');
        });

        Schema::table('bids', function (Blueprint $table) {
            $table->dropIndex('bids_user_created_at_index');
            $table->dropIndex('bids_product_amount_updated_at_index');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_delivery_lookup_index');
            $table->dropIndex('orders_payment_status_created_at_index');
            $table->dropIndex('orders_status_created_at_index');
            $table->dropIndex('orders_user_created_at_index');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_user_created_at_index');
            $table->dropIndex('notifications_user_read_index');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_auction_lookup_index');
            $table->dropIndex('products_category_created_at_index');
        });
    }
};
