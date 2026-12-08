<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('quality_improvement_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->string('code', 50);
            $table->string('title', 200);
            $table->text('problem_statement');
            $table->text('improvement_plan');
            $table->string('source_type', 40)->default('institutional_initiative');
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('source_label', 200)->nullable();
            $table->foreignId('standard_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('standard_indicator_id')->nullable()->constrained()->nullOnDelete();
            $table->text('baseline')->nullable();
            $table->text('target')->nullable();
            $table->text('success_indicator')->nullable();
            $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->enum('status', ['proposed', 'approved', 'in_progress', 'completed', 'evaluated', 'cancelled'])->default('proposed');
            $table->text('progress_notes')->nullable();
            $table->text('result_description')->nullable();
            $table->text('effectiveness_evaluation')->nullable();
            $table->boolean('target_achieved')->nullable();
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('evaluated_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['institution_id', 'code']);
            $table->index(['institution_id', 'status']);
            $table->index(['source_type', 'source_id']);
            $table->index(['responsible_user_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_improvement_programs');
    }
};
