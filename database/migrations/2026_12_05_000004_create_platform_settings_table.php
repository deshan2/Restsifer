<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 100)->default('general');
            $table->string('setting_key', 150);
            $table->longText('value')->nullable();
            $table->string('type', 30)->default('text');
            $table->boolean('is_public')->default(false);
            $table->timestamps();

            $table->unique(['group', 'setting_key']);
            $table->index(['group', 'is_public']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
    }
};