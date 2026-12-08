<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('quality_improvement_progress_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('quality_improvement_programs')->cascadeOnDelete();
            $table->date('progress_date');
            $table->unsignedTinyInteger('progress_percent');
            $table->text('notes');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['program_id', 'progress_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_improvement_progress_updates');
    }
};
