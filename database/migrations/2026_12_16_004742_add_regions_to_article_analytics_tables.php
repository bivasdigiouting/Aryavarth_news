<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('article_views', function (Blueprint $table) {
            $table->string('region', 100)->nullable()->after('country_code');
            $table->index(['viewed_at', 'region']);
            $table->index(['viewed_at', 'device_type']);
            $table->index(['viewed_at', 'referrer']);
        });

        Schema::table('article_daily_stats', function (Blueprint $table) {
            $table->json('state_breakdown')->nullable()->after('country_breakdown');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('article_daily_stats', function (Blueprint $table) {
            $table->dropColumn('state_breakdown');
        });

        Schema::table('article_views', function (Blueprint $table) {
            $table->dropIndex(['viewed_at', 'region']);
            $table->dropIndex(['viewed_at', 'device_type']);
            $table->dropIndex(['viewed_at', 'referrer']);
            $table->dropColumn('region');
        });
    }
};
