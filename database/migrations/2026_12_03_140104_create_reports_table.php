<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('reporter_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('property_id')
                ->nullable()
                ->constrained('properties')
                ->restrictOnDelete();

            $table->foreignId('reported_user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('reason', 255);

            $table->enum('status', [
                'pending',
                'under_review',
                'resolved',
                'dismissed',
            ])->default('pending');

            $table->text('resolution')->nullable();

            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['reporter_id', 'created_at']);
        });

        DB::statement("
            ALTER TABLE reports
            ADD CONSTRAINT chk_reports_exactly_one_target
            CHECK (
                (property_id IS NOT NULL AND reported_user_id IS NULL)
                OR
                (property_id IS NULL AND reported_user_id IS NOT NULL)
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};