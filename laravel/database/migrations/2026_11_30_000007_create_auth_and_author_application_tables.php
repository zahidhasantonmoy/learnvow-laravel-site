<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 24)->index();
            $table->string('code_hash', 255);
            $table->string('purpose', 24)->default('auth');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['phone', 'consumed_at', 'expires_at'], 'otp_codes_lookup_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id', 191)->nullable()->unique()->after('email_verified_at');
        });

        Schema::table('authors', function (Blueprint $table) {
            $table->string('id_document_disk', 32)->default('r2')->after('bank_routing_number');
            $table->string('id_document_path', 500)->nullable()->after('id_document_disk');
            $table->text('rejection_reason')->nullable()->after('approved_at');
        });
    }

    public function down(): void
    {
        Schema::table('authors', function (Blueprint $table) {
            $table->dropColumn(['id_document_disk', 'id_document_path', 'rejection_reason']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn('google_id');
        });

        Schema::dropIfExists('otp_codes');
    }
};
