<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_settings')) {
            Schema::create('store_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 80)->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });

            $now = now();
            DB::table('store_settings')->insert([
                ['key' => 'ppn_enabled', 'value' => '1', 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'ppn_rate', 'value' => '11', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'tax_rate')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->decimal('tax_rate', 5, 2)->default(0)->after('surcharge');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'tax_rate')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('tax_rate');
            });
        }

        Schema::dropIfExists('store_settings');
    }
};
