<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_messages', function (Blueprint $table): void {
            $table->boolean('is_internal')->default(false)->after('body');
            $table->index(['support_ticket_id', 'is_internal'], 'support_messages_ticket_internal_idx');
        });
    }

    public function down(): void
    {
        Schema::table('support_messages', function (Blueprint $table): void {
            $table->dropIndex('support_messages_ticket_internal_idx');
            $table->dropColumn('is_internal');
        });
    }
};
