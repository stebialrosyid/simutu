<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration {
    public function up(): void
    {
        $tableName = 'quality_improvement_progress_updates';

        if (!Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->foreignId('program_id')->constrained('quality_improvement_programs')->cascadeOnDelete();
                $table->date('progress_date');
                $table->unsignedTinyInteger('progress_percent');
                $table->text('notes');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['program_id', 'progress_date'], 'qip_progress_date_idx');
            });

            return;
        }

        // MySQL may leave the table in place when adding an overlong index name fails.
        // Complete that partially applied migration safely on the next run.
        if (!Schema::hasIndex($tableName, ['program_id', 'progress_date'])) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->index(['program_id', 'progress_date'], 'qip_progress_date_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_improvement_progress_updates');
    }
};
