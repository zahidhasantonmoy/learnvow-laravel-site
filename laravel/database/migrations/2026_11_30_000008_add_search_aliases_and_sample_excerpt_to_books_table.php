<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->text('search_aliases')->nullable()->after('description_en');
            $table->longText('sample_excerpt')->nullable()->after('search_aliases');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['search_aliases', 'sample_excerpt']);
        });
    }
};
