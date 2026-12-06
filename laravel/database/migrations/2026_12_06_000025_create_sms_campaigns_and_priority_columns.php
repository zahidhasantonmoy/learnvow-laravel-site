<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 160);
            $table->string('type', 24)->default('broadcast'); // individual | broadcast
            $table->string('channel', 16)->default('sms'); // sms | email | both
            $table->string('audience_segment', 48)->default('custom_numbers');
            $table->string('email_subject', 190)->nullable();
            $table->text('message_template');
            $table->text('email_body')->nullable();
            $table->string('status', 24)->default('sending'); // queued | sending | paused | completed | cancelled
            $table->unsignedInteger('total_sms_recipients')->default(0);
            $table->unsignedInteger('total_email_recipients')->default(0);
            $table->unsignedInteger('email_sent_count')->default(0);
            $table->unsignedInteger('email_failed_count')->default(0);
            $table->unsignedTinyInteger('estimated_segments_per_sms')->default(1);
            $table->timestamp('scheduled_at')->nullable();
            $table->boolean('respect_quiet_hours')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'scheduled_at']);
        });

        Schema::table('sms_outbox', function (Blueprint $table): void {
            $table->unsignedTinyInteger('priority')->default(10)->after('purpose'); // 10=OTP, 5=individual, 1=broadcast
            $table->foreignId('campaign_id')->nullable()->after('priority')->constrained('sms_campaigns')->nullOnDelete();
            $table->timestamp('scheduled_at')->nullable()->after('expires_at');

            $table->index(['status', 'priority', 'id'], 'sms_outbox_priority_idx');
            $table->index('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::table('sms_outbox', function (Blueprint $table): void {
            $table->dropIndex('sms_outbox_priority_idx');
            $table->dropIndex(['scheduled_at']);
            $table->dropConstrainedForeignId('campaign_id');
            $table->dropColumn(['priority', 'scheduled_at']);
        });

        Schema::dropIfExists('sms_campaigns');
    }
};
