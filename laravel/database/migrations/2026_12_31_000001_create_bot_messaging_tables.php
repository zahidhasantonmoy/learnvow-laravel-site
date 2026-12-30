<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_conversations', function (Blueprint $table): void {
            $table->id();
            $table->string('channel', 20)->index(); // messenger | whatsapp
            $table->string('external_user_id', 120); // PSID or WhatsApp E.164/wa_id
            $table->string('page_or_phone_id', 120)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 160)->nullable();
            $table->string('mode', 30)->default('bot_active')->index(); // bot_active | human_handoff | blocked
            $table->string('locale', 10)->default('bn');
            $table->timestamp('last_user_message_at')->nullable();
            $table->timestamp('last_bot_reply_at')->nullable();
            $table->string('handoff_reason', 255)->nullable();
            $table->timestamp('handoff_at')->nullable();
            $table->foreignId('resumed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['channel', 'external_user_id'], 'bot_conv_channel_ext_unique');
        });

        Schema::create('bot_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bot_conversation_id')->constrained('bot_conversations')->cascadeOnDelete();
            $table->string('external_message_id', 191)->nullable()->unique();
            $table->string('direction', 10); // in | out
            $table->string('sender_type', 20); // customer | bot | human_agent | system
            $table->text('body');
            $table->string('model_used', 80)->nullable();
            $table->json('tool_calls')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('bot_user_links', function (Blueprint $table): void {
            $table->id();
            $table->string('channel', 20);
            $table->string('external_user_id', 120);
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('verified_via', 30); // phone_otp | email_otp | chat_register
            $table->timestamp('verified_at');
            $table->timestamps();

            $table->unique(['channel', 'external_user_id'], 'bot_link_channel_ext_unique');
            $table->index(['user_id', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_user_links');
        Schema::dropIfExists('bot_messages');
        Schema::dropIfExists('bot_conversations');
    }
};
