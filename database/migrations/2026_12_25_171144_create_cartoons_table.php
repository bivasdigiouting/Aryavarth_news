<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cartoons', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 180)->nullable();
            $table->string('image_path', 500);
            $table->text('short_story')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cartoons');
    }
};
