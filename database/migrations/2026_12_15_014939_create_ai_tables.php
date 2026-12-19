<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_generations', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->foreignId('article_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
            $table->enum('type', ['extract', 'generate', 'regenerate_field', 'suggest_tags', 'seo_check'])->default('generate');
            $table->string('model')->nullable();
            $table->text('prompt')->nullable();
            $table->longText('input_data')->nullable();
            $table->longText('output_data')->nullable();
            $table->json('structured_output')->nullable();
            $table->integer('prompt_tokens')->default(0);
            $table->integer('completion_tokens')->default(0);
            $table->integer('total_tokens')->default(0);
            $table->decimal('cost_usd', 10, 6)->default(0);
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'retrying'])->default('pending');
            $table->text('error_message')->nullable();
            $table->integer('retry_count')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['article_id', 'type']);
            $table->index(['admin_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('ai_prompts', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('system_prompt');
            $table->text('user_prompt_template');
            $table->json('variables')->nullable();
            $table->string('model')->nullable();
            $table->integer('temperature')->default(70);
            $table->integer('max_tokens')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_prompts');
        Schema::dropIfExists('ai_generations');
    }
};
