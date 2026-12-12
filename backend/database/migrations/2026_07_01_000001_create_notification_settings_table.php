<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notification_settings')) {
            return;
        }

        Schema::create('notification_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('email_enabled')->default(true);
            $table->boolean('whatsapp_enabled')->default(true);
            $table->string('owner_whatsapp', 30)->nullable();
            $table->string('owner_email')->nullable();
            $table->boolean('notify_lease_reminder')->default(true);
            $table->boolean('notify_application_approved')->default(true);
            $table->boolean('notify_application_rejected')->default(true);
            $table->boolean('notify_payment_paid')->default(true);
            $table->boolean('notify_new_application_owner')->default(true);
            $table->unsignedInteger('reminder_send_delay_ms')->default(1500);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};
