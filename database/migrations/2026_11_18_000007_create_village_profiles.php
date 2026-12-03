<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_profiles', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('name', 160);
            $table->string('head_name', 160)->nullable();
            $table->string('postal_code', 5)->nullable();
            $table->string('address', 255)->nullable();
            $table->text('vision_mission')->nullable();
            $table->text('history')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('head_photo_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_profiles');
    }
};
