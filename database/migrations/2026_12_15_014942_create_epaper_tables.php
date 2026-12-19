<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('epaper_editions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->date('edition_date');
            $table->string('region')->nullable();
            $table->string('edition_name')->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->text('description')->nullable();
            $table->enum('status', ['draft', 'processing', 'published', 'archived'])->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->boolean('allow_pdf_download')->default(true);
            $table->integer('page_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['edition_date', 'status']);
            $table->index(['region', 'status']);
        });

        Schema::create('epaper_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edition_id')->constrained('epaper_editions')->cascadeOnDelete();
            $table->string('original_filename');
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('mime_type');
            $table->unsignedBigInteger('file_size');
            $table->enum('type', ['pdf', 'images', 'zip', 'word', 'powerpoint', 'opendocument', 'other']);
            $table->enum('status', ['uploaded', 'processing', 'completed', 'failed'])->default('uploaded');
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->index(['edition_id', 'type']);
        });

        Schema::create('epaper_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edition_id')->constrained('epaper_editions')->cascadeOnDelete();
            $table->unsignedInteger('page_number');
            $table->foreignId('media_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('thumbnail_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('label')->nullable();
            $table->timestamps();
            $table->unique(['edition_id', 'page_number']);
            $table->index(['edition_id', 'page_number']);
        });

        Schema::create('epaper_guest_previews', function (Blueprint $table) {
            $table->id();
            $table->string('session_token')->unique();
            $table->string('hashed_ip');
            $table->foreignId('edition_id')->nullable()->constrained('epaper_editions')->nullOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['session_token', 'expires_at']);
            $table->index(['hashed_ip', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('epaper_guest_previews');
        Schema::dropIfExists('epaper_pages');
        Schema::dropIfExists('epaper_files');
        Schema::dropIfExists('epaper_editions');
    }
};
