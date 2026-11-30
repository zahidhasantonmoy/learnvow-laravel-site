<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->timestamp('author_contract_accepted_at')->nullable()->after('release_at');
            $table->string('author_contract_version', 32)->nullable()->after('author_contract_accepted_at');
        });

        Schema::table('print_orders', function (Blueprint $table): void {
            $table->unsignedInteger('platform_share_poisha')->default(0)->after('author_share_poisha');
            $table->string('payment_method', 24)->default('manual')->after('type'); // manual|cod|wallet
        });
    }

    public function down(): void
    {
        Schema::table('print_orders', function (Blueprint $table): void {
            $table->dropColumn(['platform_share_poisha', 'payment_method']);
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->dropColumn(['author_contract_accepted_at', 'author_contract_version']);
        });
    }
};
