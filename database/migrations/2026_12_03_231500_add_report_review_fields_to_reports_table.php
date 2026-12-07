<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->string('category', 100)
                ->default('other')
                ->after('reason');

            $table->foreignId('moderator_id')
                ->nullable()
                ->after('reported_user_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('assigned_at')
                ->nullable()
                ->after('resolution');

            $table->index(['moderator_id', 'status']);
            $table->index(['category', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex(['moderator_id', 'status']);
            $table->dropIndex(['category', 'status']);
            $table->dropForeign(['moderator_id']);

            $table->dropColumn([
                'category',
                'moderator_id',
                'assigned_at',
            ]);
        });
    }
};