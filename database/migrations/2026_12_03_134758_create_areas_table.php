<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id('area_id');

            $table->foreignId('city_id')
                ->constrained('cities')
                ->restrictOnDelete();

            $table->string('area_name', 100);

            $table->unique(['city_id', 'area_name']);
            $table->unique(['city_id', 'area_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('areas');
    }
};