<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('viewing_requests', function (Blueprint $table) {
            $table->enum('initiated_by', ['tenant', 'landlord'])
                ->default('tenant')
                ->after('status');

            $table->foreignId('invited_by_id')
                ->nullable()
                ->after('initiated_by')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('viewing_requests', function (Blueprint $table) {
            $table->dropForeign(['invited_by_id']);
            $table->dropColumn(['invited_by_id', 'initiated_by']);
        });
    }
};