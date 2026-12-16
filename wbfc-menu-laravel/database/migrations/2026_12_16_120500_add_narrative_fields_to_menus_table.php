<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            if (! Schema::hasColumn('menus', 'story')) {
                $table->text('story')->nullable()->after('composition');
            }
            if (! Schema::hasColumn('menus', 'tasting_notes')) {
                $table->string('tasting_notes', 255)->nullable()->after('story');
            }
            if (! Schema::hasColumn('menus', 'serving_recommendation')) {
                $table->text('serving_recommendation')->nullable()->after('tasting_notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $columns = array_filter(
                ['story', 'tasting_notes', 'serving_recommendation'],
                fn (string $col) => Schema::hasColumn('menus', $col)
            );
            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
