<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ami_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->string('code', 40);
            $table->string('title', 200);
            $table->string('academic_year', 20)->nullable();
            $table->date('period_start');
            $table->date('period_end');
            $table->enum('status', ['draft', 'planned', 'in_progress', 'completed', 'closed'])->default('draft');
            $table->text('scope')->nullable();
            $table->text('objectives')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['institution_id', 'code']);
            $table->index(['institution_id', 'status']);
            $table->index(['period_start', 'period_end']);
        });

        Schema::create('ami_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ami_cycle_id')->constrained('ami_cycles')->cascadeOnDelete();
            $table->enum('auditee_type', ['institution', 'faculty', 'study_program', 'unit']);
            $table->foreignId('faculty_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('study_program_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('lead_auditor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('scope_note')->nullable();
            $table->enum('status', ['assigned', 'in_progress', 'submitted', 'reviewed'])->default('assigned');
            $table->text('auditee_response')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['ami_cycle_id', 'status']);
        });

        Schema::create('ami_assignment_auditors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ami_assignment_id')->constrained('ami_assignments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('role', 30)->default('auditor');
            $table->timestamps();
            $table->unique(['ami_assignment_id', 'user_id']);
        });

        Schema::create('ami_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ami_assignment_id')->constrained('ami_assignments')->cascadeOnDelete();
            $table->foreignId('standard_version_id')->nullable()->constrained('standard_versions')->restrictOnDelete();
            $table->foreignId('standard_indicator_id')->nullable()->constrained('standard_indicators')->restrictOnDelete();
            $table->string('standard_code', 40);
            $table->string('indicator_code', 40);
            $table->text('indicator_statement');
            $table->enum('assessment_status', ['not_assessed', 'compliant', 'minor_nc', 'major_nc', 'observation', 'good_practice', 'not_applicable'])->default('not_assessed');
            $table->text('auditor_notes')->nullable();
            $table->text('evidence_summary')->nullable();
            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamps();
            $table->unique(['ami_assignment_id', 'standard_code', 'indicator_code'], 'ami_checklist_unique');
            $table->index(['ami_assignment_id', 'assessment_status']);
        });

        Schema::create('ami_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ami_assignment_id')->constrained('ami_assignments')->cascadeOnDelete();
            $table->foreignId('ami_checklist_item_id')->nullable()->constrained('ami_checklist_items')->nullOnDelete();
            $table->string('finding_code', 40);
            $table->enum('finding_type', ['major_nc', 'minor_nc', 'observation', 'good_practice']);
            $table->string('title', 200);
            $table->text('description');
            $table->text('requirement_reference')->nullable();
            $table->text('root_cause')->nullable();
            $table->text('corrective_action')->nullable();
            $table->foreignId('action_owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->enum('status', ['open', 'in_progress', 'submitted', 'verified', 'rejected', 'closed'])->default('open');
            $table->text('verification_notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['ami_assignment_id', 'finding_code']);
            $table->index(['status', 'due_date']);
            $table->index(['ami_assignment_id', 'finding_type']);
        });

        Schema::create('ami_evidences', function (Blueprint $table) {
            $table->id();
            $table->morphs('evidenceable');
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
        Schema::dropIfExists('ami_evidences');
        Schema::dropIfExists('ami_findings');
        Schema::dropIfExists('ami_checklist_items');
        Schema::dropIfExists('ami_assignment_auditors');
        Schema::dropIfExists('ami_assignments');
        Schema::dropIfExists('ami_cycles');
    }
};
