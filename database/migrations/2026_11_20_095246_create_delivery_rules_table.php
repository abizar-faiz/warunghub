<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warung_id')->constrained('warungs')->cascadeOnDelete();
            $table->string('target_type');
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('destination_id')->nullable()->constrained('delivery_destinations')->nullOnDelete();
            $table->string('delivery_type');
            $table->boolean('is_served')->default(true);
            $table->unsignedInteger('minimum_subtotal')->default(0);
            $table->string('delivery_fee_type')->default('confirm');
            $table->unsignedInteger('delivery_fee')->default(0);
            $table->unsignedInteger('packaging_fee_per_person')->default(0);
            $table->boolean('packaging_fee_confirmed')->default(false);
            $table->unsignedInteger('order_fee')->default(0);
            $table->boolean('order_fee_confirmed')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(
                ['warung_id', 'delivery_type', 'target_type', 'location_id', 'destination_id'],
                'delivery_rules_unique_target'
            );
            $table->index(['warung_id', 'is_served']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_rules');
    }
};
