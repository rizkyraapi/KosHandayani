<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notification_logs')) {
            return;
        }

        Schema::create('notification_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('room_occupancy_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('rental_application_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type', 64);
            $table->string('channel', 20);
            $table->string('recipient');
            $table->string('recipient_name')->nullable();
            $table->string('subject')->nullable();
            $table->text('message');
            $table->json('payload')->nullable();
            $table->string('status', 20)->default('sent');
            $table->text('error_message')->nullable();
            $table->string('external_id', 128)->nullable();
            $table->unsignedSmallInteger('attempts')->default(1);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['event_type', 'status'], 'notification_logs_event_status_idx');
            $table->index(['channel', 'status'], 'notification_logs_channel_status_idx');
            $table->index('created_at', 'notification_logs_created_at_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
