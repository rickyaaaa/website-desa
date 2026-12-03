<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_budget_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['revenue', 'expenditure', 'development']);
            $table->string('path')->unique();
            $table->string('original_name');
            $table->unsignedInteger('size_bytes');
            $table->timestamps();
            $table->unique(['village_budget_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_documents');
    }
};
