<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_rule_id')->constrained('delivery_rules')->cascadeOnDelete();
            $table->unsignedTinyInteger('day');
            $table->boolean('is_24h')->default(false);
            $table->boolean('is_closed')->default(false);
            $table->time('open_time')->nullable();
            $table->time('close_time')->nullable();
            $table->timestamps();
            $table->unique(['delivery_rule_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_hours');
    }
};
