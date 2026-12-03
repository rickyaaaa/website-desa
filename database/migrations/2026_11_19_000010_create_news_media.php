<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_article_id')->constrained('news')->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('path')->unique();
            $table->string('mime_type', 64);
            $table->string('original_name');
            $table->string('caption', 500)->nullable();
            $table->unsignedInteger('position');
            $table->timestamps();
            $table->index(['news_article_id', 'position', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_media');
    }
};
