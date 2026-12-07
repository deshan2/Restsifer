<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('viewing_requests', function (Blueprint $table) {
            $table->enum('status', [
                'pending',
                'confirmed',
                'declined',
                'completed',
                'cancelled',
            ])->default('pending')->change();
        });
    }

    public function down(): void
    {
        if (DB::table('viewing_requests')->where('status', 'completed')->exists()) {
            throw new RuntimeException(
                'Cannot roll back viewing request status migration while completed viewing requests exist.'
            );
        }

        Schema::table('viewing_requests', function (Blueprint $table) {
            $table->enum('status', [
                'pending',
                'confirmed',
                'declined',
                'cancelled',
            ])->default('pending')->change();
        });
    }
};