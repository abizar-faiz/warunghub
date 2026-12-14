<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warungs', function (Blueprint $table) {
            $table->index(['status', 'delivery_active'], 'warungs_status_delivery_active_index');
        });

        Schema::table('analytics_events', function (Blueprint $table) {
            $table->index('created_at', 'analytics_events_created_at_index');
            $table->index(['name', 'created_at'], 'analytics_events_name_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('analytics_events', function (Blueprint $table) {
            $table->dropIndex('analytics_events_created_at_index');
            $table->dropIndex('analytics_events_name_created_at_index');
        });

        Schema::table('warungs', function (Blueprint $table) {
            $table->dropIndex('warungs_status_delivery_active_index');
        });
    }
};
