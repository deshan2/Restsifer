<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_search_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('city_id')
                ->nullable()
                ->constrained('cities')
                ->nullOnDelete();

            $table->foreignId('property_type_id')
                ->nullable()
                ->constrained('property_types')
                ->nullOnDelete();

            $table->timestamp('searched_at')->useCurrent();

            $table->index(['city_id', 'searched_at']);
            $table->index(['property_type_id', 'searched_at']);
            $table->index('searched_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_search_logs');
    }
};