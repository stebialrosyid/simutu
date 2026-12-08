<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('quality_improvement_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quality_improvement_program_id')->constrained('quality_improvement_programs')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('note');
            $table->timestamps();
            $table->index(['quality_improvement_program_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_improvement_progress');
    }
};
