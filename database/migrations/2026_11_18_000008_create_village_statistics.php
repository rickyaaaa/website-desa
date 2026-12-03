<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_statistics', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedInteger('population')->default(0);
            $table->decimal('area_hectares', 12, 2)->default(0);
            $table->unsignedInteger('households')->default(0);
            $table->unsignedInteger('hamlets')->default(0);
            $table->unsignedInteger('rt')->default(0);
            $table->unsignedInteger('rw')->default(0);
            $table->unsignedInteger('male')->default(0);
            $table->unsignedInteger('female')->default(0);
            $table->json('age_breakdown')->nullable();
            $table->json('occupation_breakdown')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_statistics');
    }
};
