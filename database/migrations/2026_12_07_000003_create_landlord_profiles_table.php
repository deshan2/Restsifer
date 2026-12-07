<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landlord_profiles', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->primary()
                ->constrained('users')
                ->cascadeOnDelete();

            $table->enum('profile_type', ['individual', 'agency'])
                ->default('individual');

            $table->string('business_name', 180)->nullable();
            $table->string('registration_number', 100)->nullable();
            $table->text('business_address')->nullable();
            $table->string('website_url', 255)->nullable();
            $table->text('business_description')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landlord_profiles');
    }
};