<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_blocks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('blocker_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('blocked_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('enquiry_id')
                ->constrained('enquiries')
                ->restrictOnDelete();

            $table->string('reason', 255)->nullable();

            $table->timestamps();

            $table->unique(
                ['blocker_id', 'blocked_user_id'],
                'user_blocks_blocker_blocked_unique'
            );

            $table->index(['enquiry_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_blocks');
    }
};