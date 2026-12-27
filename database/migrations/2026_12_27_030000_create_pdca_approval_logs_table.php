<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pdca_approval_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pdca_report_id')
                ->constrained('pdca_reports')
                ->cascadeOnDelete();
            $table->string('stage', 20); // qa | stage1 | stage2
            $table->string('action', 20); // submitted | resubmitted | approved | rejected
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('action_at');
            $table->text('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pdca_approval_logs');
    }
};
