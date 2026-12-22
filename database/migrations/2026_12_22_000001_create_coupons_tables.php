<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('coupon_batches')) {
            Schema::create('coupon_batches', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('prefix', 20);
                $table->string('discount_type', 10); // percent | fixed
                $table->decimal('discount_value', 10, 2);
                $table->decimal('max_discount', 10, 2)->nullable();
                $table->decimal('min_order', 10, 2)->nullable();
                $table->date('expires_at')->nullable();
                $table->unsignedInteger('uses_per_code')->nullable()->default(1); // NULL = unlimited
                $table->boolean('once_per_customer')->default(false);
                $table->boolean('is_active')->default(true);
                $table->string('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('coupons')) {
            Schema::create('coupons', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('coupon_batch_id')->index();
                $table->string('code', 50)->unique();
                $table->unsignedInteger('uses_count')->default(0);
                $table->timestamp('used_at')->nullable();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->timestamps();
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'coupon_code')) {
                $table->string('coupon_code', 50)->nullable()->after('shipping_cost');
            }
            if (!Schema::hasColumn('orders', 'discount_amount')) {
                $table->decimal('discount_amount', 10, 2)->default(0)->after('coupon_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach (['coupon_code', 'discount_amount'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('coupon_batches');
    }
};
