<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration {
    public function up(): void
    {
        $tableName = 'quality_improvement_evidences';

        if (!Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->foreignId('program_id')->constrained('quality_improvement_programs')->cascadeOnDelete();
                $table->string('file_path', 500);
                $table->string('storage_disk', 20)->default('local');
                $table->string('original_name', 255);
                $table->string('mime_type', 150)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('description', 1000)->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['program_id', 'created_at'], 'qip_evidence_program_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_improvement_evidences');
    }
};
