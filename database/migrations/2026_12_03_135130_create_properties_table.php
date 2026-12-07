<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();

            $table->foreignId('owner_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('agent_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('title', 200);
            $table->text('description')->nullable();

            $table->foreignId('property_type_id')
                ->constrained('property_types')
                ->restrictOnDelete();

            $table->decimal('rent', 12, 2);
            $table->decimal('deposit', 12, 2)->default(0);
            $table->char('currency', 3)->default('LKR');

            $table->enum('rent_period', [
                'daily',
                'weekly',
                'monthly',
            ])->default('monthly');

            $table->foreignId('city_id')
                ->constrained('cities')
                ->restrictOnDelete();

            $table->unsignedBigInteger('area_id');

            $table->foreign(['city_id', 'area_id'])
                ->references(['city_id', 'area_id'])
                ->on('areas')
                ->restrictOnDelete();

            $table->unsignedTinyInteger('bedrooms')->default(0);
            $table->unsignedTinyInteger('bathrooms')->default(0);

            $table->decimal('size', 10, 2)->nullable();

            $table->enum('size_unit', [
                'sqft',
                'sqm',
            ])->default('sqft');

            $table->boolean('is_furnished')->default(false);

            $table->enum('status', [
                'pending',
                'active',
                'rejected',
                'rented',
                'paused',
                'archived',
            ])->default('pending');

            $table->date('available_from')->nullable();

            $table->timestamps();

            $table->index(['status', 'city_id']);
            $table->index(['property_type_id', 'status']);
            $table->index(['rent', 'status']);
            $table->index(['available_from', 'status']);
            $table->index(['owner_id', 'status']);
            $table->index(['agent_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};