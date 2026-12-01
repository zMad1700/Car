<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->string('pickup_inspection_photo')->nullable()->after('remarks');
            $table->string('return_inspection_photo')->nullable()->after('pickup_inspection_photo');
        });
    }

    public function down(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->dropColumn(['pickup_inspection_photo', 'return_inspection_photo']);
        });
    }
};
