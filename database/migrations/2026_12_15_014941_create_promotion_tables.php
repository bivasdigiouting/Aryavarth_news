<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('media_id')->nullable()->constrained()->nullOnDelete();
            $table->string('link_url');
            $table->enum('placement', ['top', 'middle', 'end', 'sidebar'])->default('middle');
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->integer('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->integer('impression_limit')->nullable();
            $table->integer('click_limit')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['placement', 'is_active', 'starts_at', 'ends_at']);
            $table->index(['category_id', 'is_active']);
        });

        Schema::create('sponsor_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sponsor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->enum('placement', ['top', 'middle', 'end', 'sidebar']);
            $table->timestamps();
            $table->unique(['sponsor_id', 'article_id']);
        });

        Schema::create('sponsor_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sponsor_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->integer('impressions')->default(0);
            $table->integer('clicks')->default(0);
            $table->timestamps();
            $table->unique(['sponsor_id', 'date']);
            $table->index(['date']);
        });

        Schema::create('video_items', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->enum('type', ['youtube_video', 'youtube_playlist', 'x_post', 'x_profile']);
            $table->string('source_url');
            $table->string('embed_id')->nullable();
            $table->foreignId('media_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_items');
        Schema::dropIfExists('sponsor_stats');
        Schema::dropIfExists('sponsor_placements');
        Schema::dropIfExists('sponsors');
    }
};
