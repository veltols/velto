<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'allow_preorder')) {
            Schema::table('products', function (Blueprint $table) {
                // false = a size with no stock shows SOLD OUT; true = it can still be ordered (made to order)
                $table->boolean('allow_preorder')->default(false)->after('is_active');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'allow_preorder')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('allow_preorder');
            });
        }
    }
};
