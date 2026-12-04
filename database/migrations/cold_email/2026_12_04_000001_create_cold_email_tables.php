<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cold email outreach: recipients imported from CSV, each also created as a student
 * account, and a single settings row that switches the scheduled sender on or off.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('cold_email_recipients', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->unique();
            // The plain password is needed to put in the email, so it is stored encrypted (never as plain text).
            $table->text('password_encrypted');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // 0 = waiting to be sent, 1 = sent.
            $table->unsignedTinyInteger('processed_status')->default(0)->index();
            $table->timestamp('processed_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            // Opt-out link in every email; unsubscribed recipients are never sent to.
            $table->string('unsubscribe_token', 64)->unique();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cold_email_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(false);
            // Emails sent per scheduled run (every 5 minutes).
            $table->unsignedSmallInteger('batch_size')->default(20);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cold_email_settings');
        Schema::dropIfExists('cold_email_recipients');
    }
};
