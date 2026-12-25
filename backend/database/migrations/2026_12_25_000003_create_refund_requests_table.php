<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->decimal('refundable_amount', 10, 2)->default(0);
            $table->unsignedTinyInteger('refund_percentage')->default(0);
            $table->string('policy_tier', 140);
            $table->enum('payment_method', ['cash', 'gcash', 'card'])->default('gcash');
            $table->enum('status', ['pending', 'approved', 'rejected', 'non_refundable'])->default('pending');
            $table->text('customer_reason')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->dateTime('refunded_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'refund_requests_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_requests');
    }
};
