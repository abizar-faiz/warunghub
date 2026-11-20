<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warung_id')->constrained('warungs')->cascadeOnDelete();
            $table->string('menu_name');
            $table->text('description')->nullable();
            $table->integer('price');
            $table->string('menu_type')->default('paket'); // paket, nasi, lauk, minuman
            $table->string('availability')->default('tersedia'); // tersedia, habis, belum_diperbarui
            $table->string('photo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('status_updated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};