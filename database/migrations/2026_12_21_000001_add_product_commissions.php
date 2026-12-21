<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('commission_rate', 5, 2)->default(0)->after('price');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('commission_total', 10, 2)->default(0)->after('total');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('commission_total');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('commission_rate');
        });
    }
};
