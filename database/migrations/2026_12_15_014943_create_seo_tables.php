<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->string('hashed_ip');
            $table->string('user_agent_hash')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('referrer')->nullable();
            $table->enum('device_type', ['desktop', 'mobile', 'tablet', 'bot'])->default('desktop');
            $table->string('country_code', 2)->nullable();
            $table->integer('read_time_seconds')->default(0);
            $table->boolean('is_bot')->default(false);
            $table->timestamp('viewed_at');
            $table->index(['article_id', 'viewed_at']);
            $table->index(['hashed_ip', 'article_id', 'viewed_at']);
            $table->index(['user_id', 'viewed_at']);
            $table->index(['is_bot', 'viewed_at']);
        });

        Schema::create('article_daily_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->integer('views')->default(0);
            $table->integer('unique_views')->default(0);
            $table->integer('reactions')->default(0);
            $table->integer('comments')->default(0);
            $table->integer('shares')->default(0);
            $table->integer('avg_read_time_seconds')->default(0);
            $table->json('referrer_breakdown')->nullable();
            $table->json('device_breakdown')->nullable();
            $table->json('country_breakdown')->nullable();
            $table->timestamps();
            $table->unique(['article_id', 'date']);
            $table->index(['date']);
        });

        Schema::create('search_console_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->nullable()->constrained()->nullOnDelete();
            $table->string('query');
            $table->string('page_url');
            $table->integer('clicks')->default(0);
            $table->integer('impressions')->default(0);
            $table->decimal('ctr', 5, 4)->default(0);
            $table->decimal('position', 5, 2)->default(0);
            $table->date('date');
            $table->timestamps();
            $table->index(['article_id', 'date']);
            $table->index(['query', 'date']);
            $table->index(['page_url', 'date']);
        });

        Schema::create('not_found_logs', function (Blueprint $table) {
            $table->id();
            $table->string('url');
            $table->string('referrer')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('hashed_ip');
            $table->integer('hit_count')->default(1);
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');
            $table->timestamps();
            $table->unique('url');
            $table->index(['last_seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('not_found_logs');
        Schema::dropIfExists('search_console_stats');
        Schema::dropIfExists('article_daily_stats');
        Schema::dropIfExists('article_views');
    }
};
