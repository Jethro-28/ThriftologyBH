<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vouchers')) {
            Schema::table('vouchers', function (Blueprint $table) {
                if (! Schema::hasColumn('vouchers', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->after('id')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('vouchers', 'name')) {
                    $table->string('name')->nullable()->after('created_by');
                }
                if (! Schema::hasColumn('vouchers', 'type')) {
                    $table->string('type')->default('fixed')->after('code');
                }
                if (! Schema::hasColumn('vouchers', 'value')) {
                    $table->decimal('value', 10, 3)->default(0)->after('type');
                }
                if (! Schema::hasColumn('vouchers', 'maximum_discount')) {
                    $table->decimal('maximum_discount', 10, 3)->nullable()->after('minimum_spend');
                }
                if (! Schema::hasColumn('vouchers', 'per_customer_limit')) {
                    $table->unsignedInteger('per_customer_limit')->default(1)->after('usage_limit');
                }
            });

            if (Schema::hasColumn('vouchers', 'title')) {
                DB::table('vouchers')
                    ->whereNull('name')
                    ->whereNotNull('title')
                    ->update(['name' => DB::raw('title')]);
            }

            if (Schema::hasColumn('vouchers', 'discount_value')) {
                DB::table('vouchers')
                    ->where('value', 0)
                    ->whereNotNull('discount_value')
                    ->update(['value' => DB::raw('discount_value')]);
            }

            if (Schema::hasColumn('vouchers', 'discount_type')) {
                DB::table('vouchers')
                    ->whereIn('discount_type', ['percentage', 'percent'])
                    ->update(['type' => 'percent']);

                DB::table('vouchers')
                    ->whereIn('discount_type', ['fixed', 'amount'])
                    ->update(['type' => 'fixed']);
            }

            return;
        }

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('code')->unique();
            $table->enum('type', ['fixed', 'percent'])->default('fixed');
            $table->decimal('value', 10, 3);
            $table->decimal('minimum_spend', 10, 3)->default(0);
            $table->decimal('maximum_discount', 10, 3)->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('per_customer_limit')->default(1);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
