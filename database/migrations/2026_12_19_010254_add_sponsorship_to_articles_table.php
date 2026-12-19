<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->string('sponsor_name', 120)->nullable();
            $table->string('sponsor_url', 2048)->nullable()->after('sponsor_name');
            $table->string('sponsor_image_url', 2048)->nullable()->after('sponsor_url');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn(['sponsor_name', 'sponsor_url', 'sponsor_image_url']);
        });
    }
};
