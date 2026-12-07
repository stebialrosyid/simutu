<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('self_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->string('title', 200);
            $table->date('period_start');
            $table->date('period_end');
            $table->enum('status', ['draft', 'in_progress', 'submitted', 'returned', 'verified', 'closed'])->default('draft');
            $table->text('review_notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['institution_id', 'status']);
            $table->index(['period_start', 'period_end']);
        });

        Schema::create('self_evaluation_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('self_evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('standard_indicator_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('achievement_status', ['not_achieved', 'partially_achieved', 'achieved', 'exceeded'])->default('not_achieved');
            $table->decimal('score', 5, 2)->nullable();
            $table->text('narrative')->nullable();
            $table->text('strengths')->nullable();
            $table->text('weaknesses')->nullable();
            $table->text('follow_up_plan')->nullable();
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['self_evaluation_id', 'achievement_status'], 'ser_eval_status_idx');
        });

        Schema::create('self_evaluation_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('self_evaluation_result_id')->constrained()->cascadeOnDelete();
            $table->string('file_path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->text('description')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('self_evaluation_evidences');
        Schema::dropIfExists('self_evaluation_results');
        Schema::dropIfExists('self_evaluations');
    }
};
