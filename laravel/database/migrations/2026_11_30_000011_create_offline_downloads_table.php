<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offline_downloads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('device_id', 128)->nullable();
            $table->string('access_source', 24)->default('owned'); // free|owned|premium
            $table->boolean('is_watermarked')->default(true);
            $table->string('status', 24)->default('queued'); // queued|ready|failed|revoked
            $table->string('storage_disk', 32)->default('r2');
            $table->string('storage_path', 500)->nullable(); // NEVER exposed in responses
            $table->string('watermark_token', 64)->nullable()->unique();
            $table->string('watermark_fingerprint', 128)->nullable();
            $table->unsignedBigInteger('file_size_bytes')->default(0);
            $table->unsignedInteger('download_count')->default(0);
            $table->unsignedInteger('max_downloads')->default(10);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('last_downloaded_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'book_id', 'status']);
            $table->index('watermark_fingerprint');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_downloads');
    }
};
