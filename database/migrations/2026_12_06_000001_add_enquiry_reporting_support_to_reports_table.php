<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->foreignId('enquiry_id')
                ->nullable()
                ->after('reported_user_id')
                ->constrained('enquiries')
                ->restrictOnDelete();

            $table->foreignId('message_id')
                ->nullable()
                ->after('enquiry_id')
                ->constrained('messages')
                ->restrictOnDelete();
        });

        DB::statement("
            ALTER TABLE reports
            DROP CHECK chk_reports_exactly_one_target
        ");

        DB::statement("
            ALTER TABLE reports
            ADD CONSTRAINT chk_reports_exactly_one_target
            CHECK (
                (
                    property_id IS NOT NULL
                    AND reported_user_id IS NULL
                    AND enquiry_id IS NULL
                    AND message_id IS NULL
                )
                OR
                (
                    property_id IS NULL
                    AND reported_user_id IS NOT NULL
                    AND enquiry_id IS NULL
                    AND message_id IS NULL
                )
                OR
                (
                    property_id IS NULL
                    AND reported_user_id IS NULL
                    AND enquiry_id IS NOT NULL
                    AND message_id IS NULL
                )
                OR
                (
                    property_id IS NULL
                    AND reported_user_id IS NULL
                    AND enquiry_id IS NOT NULL
                    AND message_id IS NOT NULL
                )
            )
        ");
    }

    public function down(): void
    {
        if (
            DB::table('reports')
                ->whereNotNull('enquiry_id')
                ->exists()
        ) {
            throw new RuntimeException(
                'Cannot rollback: enquiry/message reports already exist.'
            );
        }

        DB::statement("
            ALTER TABLE reports
            DROP CHECK chk_reports_exactly_one_target
        ");

        DB::statement("
            ALTER TABLE reports
            ADD CONSTRAINT chk_reports_exactly_one_target
            CHECK (
                (property_id IS NOT NULL AND reported_user_id IS NULL)
                OR
                (property_id IS NULL AND reported_user_id IS NOT NULL)
            )
        ");

        Schema::table('reports', function (Blueprint $table) {
            $table->dropForeign(['message_id']);
            $table->dropForeign(['enquiry_id']);

            $table->dropColumn([
                'message_id',
                'enquiry_id',
            ]);
        });
    }
};