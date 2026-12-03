<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_budgets', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->unsignedBigInteger('revenue');
            $table->unsignedBigInteger('expenditure');
            $table->unsignedBigInteger('development');
            $table->timestamps();
        });

        Schema::create('budget_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_budget_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['revenue', 'expenditure', 'development']);
            $table->string('label');
            $table->unsignedBigInteger('amount');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->index(['village_budget_id', 'type', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_items');
        Schema::dropIfExists('village_budgets');
    }
};
