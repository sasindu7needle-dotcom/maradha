<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone_e164', 20);
            $table->string('template');
            $table->string('purpose', 20);
            $table->nullableMorphs('related'); // the OTP or ticket it was sent for
            $table->string('wamid')->nullable()->unique()->comment('Meta message id');
            $table->string('status', 10)->default('queued');
            $table->string('error_code', 20)->nullable();
            $table->text('error_message')->nullable();
            $table->json('payload')->nullable()->comment('Never contains an OTP');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->string('destination')->comment('Phone number or email address');
            $table->string('channel', 10);
            $table->string('purpose', 20);
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('locked_until')->nullable();
            $table->foreignId('whatsapp_message_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['guest_id', 'purpose', 'created_at']); // latest code for a guest
            $table->index('expires_at'); // pruning
        });

        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $table->string('recipient');
            $table->string('mailable');
            $table->string('subject')->nullable();
            $table->nullableMorphs('related');
            $table->string('status', 10)->default('queued');
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
        Schema::dropIfExists('otp_codes');
        Schema::dropIfExists('whatsapp_messages');
    }
};
