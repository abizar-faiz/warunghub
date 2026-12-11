<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('session_id');
            $table->foreignId('warung_id')->nullable()->constrained('warungs')->nullOnDelete();
            $table->foreignId('destination_id')->nullable()->constrained('delivery_destinations')->nullOnDelete();
            $table->unsignedInteger('budget_bucket')->nullable();
            $table->unsignedTinyInteger('people')->nullable();
            $table->boolean('matched')->nullable();
            $table->string('reason_code')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_events');
    }
};
