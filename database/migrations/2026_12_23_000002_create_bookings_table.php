<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('purpose');
            $table->text('notes')->nullable();
            $table->string('destination')->nullable();
            $table->unsignedInteger('attendees')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 20);
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->dateTime('checked_out_at')->nullable();
            $table->dateTime('returned_at')->nullable();
            $table->dateTime('overdue_notified_at')->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'status', 'starts_at']);
            $table->index(['status', 'starts_at']);
            $table->index(['user_id', 'starts_at']);
        });

        Schema::create('booking_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            // Kosong bila dilakukan otomatis oleh sistem.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20);
            $table->string('note', 500)->nullable();
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_logs');
        Schema::dropIfExists('bookings');
    }
};
