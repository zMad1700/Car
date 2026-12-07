<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->enum('status', ['active', 'returned', 'overdue', 'pending_return'])
                ->default('active')
                ->change();
        });
    }

    public function down(): void
    {
        DB::table('rentals')->where('status', 'pending_return')->update(['status' => 'active']);

        Schema::table('rentals', function (Blueprint $table) {
            $table->enum('status', ['active', 'returned', 'overdue'])
                ->default('active')
                ->change();
        });
    }
};
