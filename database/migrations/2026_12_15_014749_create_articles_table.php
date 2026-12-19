<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('summary')->nullable();
            $table->json('key_points')->nullable();
            $table->longText('body')->nullable();
            $table->string('language')->default('en');
            $table->enum('status', ['draft', 'review', 'scheduled', 'published', 'archived'])->default('draft');
            $table->foreignId('primary_category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->foreignId('featured_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('focus_keyword')->nullable();
            $table->json('secondary_keywords')->nullable();
            $table->boolean('is_breaking')->default(false);
            $table->timestamp('breaking_until')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->decimal('trending_score', 10, 4)->default(0);
            $table->json('seo_checklist')->nullable();
            $table->integer('view_count')->default(0);
            $table->integer('unique_view_count')->default(0);
            $table->integer('reaction_count')->default(0);
            $table->integer('comment_count')->default(0);
            $table->integer('share_count')->default(0);
            $table->boolean('enable_sponsors')->default(true);
            $table->boolean('enable_youtube')->default(true);
            $table->boolean('enable_x')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['primary_category_id', 'status', 'published_at']);
            $table->index(['author_id', 'status']);
            $table->index(['is_breaking', 'breaking_until']);
            $table->index(['trending_score']);
            $table->index(['language', 'status']);
            if (DB::connection()->getDriverName() !== 'sqlite') {
                $table->fullText(['title', 'summary', 'body']);
            }
        });

        Schema::create('article_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->text('summary')->nullable();
            $table->json('key_points')->nullable();
            $table->longText('body')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('focus_keyword')->nullable();
            $table->json('secondary_keywords')->nullable();
            $table->json('changes_summary')->nullable();
            $table->timestamps();
            $table->index(['article_id', 'created_at']);
        });

        Schema::create('article_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->string('url');
            $table->string('title')->nullable();
            $table->text('extracted_facts')->nullable();
            $table->decimal('similarity_score', 5, 4)->nullable();
            $table->boolean('is_primary')->default(true);
            $table->timestamps();
            $table->index(['article_id', 'is_primary']);
        });

        Schema::create('slug_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('old_slug');
            $table->string('new_slug');
            $table->foreignId('article_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique('old_slug');
            $table->index('new_slug');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slug_redirects');
        Schema::dropIfExists('article_sources');
        Schema::dropIfExists('article_revisions');
        Schema::dropIfExists('articles');
    }
};
