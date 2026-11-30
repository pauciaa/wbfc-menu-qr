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
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->foreignId('coffee_origin_id')->nullable()->constrained('coffee_origins')->nullOnDelete();
            $table->string('name', 150);
            $table->string('slug', 160)->unique();
            $table->string('sub_group', 100)->nullable();
            $table->string('badge', 60)->nullable();
            $table->unsignedInteger('price');
            $table->unsignedInteger('price_hot')->nullable();
            $table->unsignedInteger('price_iced')->nullable();
            $table->json('serving_options')->nullable();
            $table->json('flavor_options')->nullable();
            $table->string('portion_label', 50)->nullable();
            $table->text('description');
            $table->text('composition')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->boolean('is_available')->default(true)->index();
            $table->boolean('is_recommended')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
