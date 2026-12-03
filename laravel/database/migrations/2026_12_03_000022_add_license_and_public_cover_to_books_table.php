<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->string('publisher', 191)->nullable()->after('published_year');
            $table->string('cover_public_path', 255)->nullable()->after('publisher');
            $table->json('license_json')->nullable()->after('cover_public_path');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->dropColumn(['publisher', 'cover_public_path', 'license_json']);
        });
    }
};
