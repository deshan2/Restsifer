<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->text('description')->after('subject');

            $table->foreignId('assigned_to')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('resolved_at')->nullable()->after('status');

            $table->index(['assigned_to', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropIndex(['assigned_to', 'status']);
            $table->dropForeign(['assigned_to']);
            $table->dropColumn([
                'description',
                'assigned_to',
                'resolved_at',
            ]);
        });
    }
};