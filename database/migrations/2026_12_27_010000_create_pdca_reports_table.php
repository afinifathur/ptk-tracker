<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pdca_reports', function (Blueprint $table) {
            $table->id();

            // Relasi 1-to-1 ke ptks; restrictOnDelete menjaga data historis PDCA
            $table->foreignId('ptk_id')
                ->unique()
                ->constrained('ptks')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // A. Riwayat Masalah
            $table->date('last_occurrence_date')->nullable();
            $table->text('occurrence_notes')->nullable();
            $table->boolean('is_recurring')->default(false);
            $table->date('recurrence_date')->nullable();

            // B. Perubahan
            $table->string('change_type', 150)->nullable();
            $table->text('previous_condition')->nullable();
            $table->text('new_condition')->nullable();

            // C. Standardisasi SOP/WI
            $table->string('sop_name')->nullable();
            $table->string('sop_number', 100)->nullable();
            $table->string('sop_revision', 50)->nullable();
            $table->string('sop_section', 100)->nullable();
            $table->string('sop_section_title')->nullable();
            $table->string('sop_link', 500)->nullable();
            $table->text('sop_change_notes')->nullable();

            // D. Verifikasi QA
            $table->boolean('sop_available_on_site')->nullable();
            $table->boolean('operator_aware')->nullable();
            $table->boolean('process_matches_sop')->nullable();
            $table->boolean('parameter_matches_standard')->nullable();
            $table->date('verification_date')->nullable();
            $table->string('verification_area')->nullable();
            $table->text('qa_findings')->nullable();
            $table->text('follow_up_recommendation')->nullable();

            // Workflow & Approval
            $table->string('status', 30)->default('Draft')->index();
            $table->timestamp('submitted_at')->nullable();

            $table->foreignId('approved_stage1_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_stage1_at')->nullable();

            $table->foreignId('approved_stage2_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_stage2_at')->nullable();

            $table->enum('last_reject_stage', ['stage1', 'stage2'])->nullable();
            $table->text('last_reject_reason')->nullable();
            $table->foreignId('last_reject_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_reject_at')->nullable();

            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pdca_reports');
    }
};
