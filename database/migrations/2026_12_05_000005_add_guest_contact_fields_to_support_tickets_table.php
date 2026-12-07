<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add guest contact details without affecting existing records.
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->string('name', 120)->nullable()->after('user_id');
            $table->string('email', 255)->nullable()->after('name');
            $table->string('phone', 30)->nullable()->after('email');
        });

        // Temporarily remove the foreign key before changing nullability.
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        // Restore the original foreign-key relationship and delete behavior.
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Never roll back while guest tickets depend on nullable user_id.
        $guestTicketsExist = DB::table('support_tickets')
            ->whereNull('user_id')
            ->exists();

        if ($guestTicketsExist) {
            throw new \RuntimeException(
                'Cannot roll back guest contact migration: guest tickets exist. '
                . 'Preserve these records before attempting rollback.'
            );
        }

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropColumn(['name', 'email', 'phone']);
        });
    }
};