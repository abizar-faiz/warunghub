<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meal_combinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warung_id')->constrained('warungs')->cascadeOnDelete();
            $table->string('type');
            $table->foreignId('rice_menu_id')->nullable()->constrained('menus')->nullOnDelete();
            $table->foreignId('side_menu_id')->nullable()->constrained('menus')->nullOnDelete();
            $table->foreignId('package_menu_id')->nullable()->constrained('menus')->nullOnDelete();
            $table->timestamps();
            $table->unique(['warung_id', 'rice_menu_id', 'side_menu_id', 'package_menu_id'], 'meal_combinations_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meal_combinations');
    }
};
