<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance', function (Blueprint $table) {
            $table->foreignId('booking_id')
                ->nullable()
                ->after('vehicle_id')
                ->constrained('bookings')
                ->nullOnDelete();
            $table->dateTime('date_started')->change();
            $table->dateTime('date_finished')->nullable()->change();
            $table->dateTime('scheduled_available_at')->nullable()->after('date_finished');
            $table->index(['status', 'scheduled_available_at'], 'maintenance_status_scheduled_idx');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance', function (Blueprint $table) {
            $table->dropIndex('maintenance_status_scheduled_idx');
            $table->dropConstrainedForeignId('booking_id');
            $table->dropColumn('scheduled_available_at');
            $table->date('date_started')->change();
            $table->date('date_finished')->nullable()->change();
        });
    }
};
