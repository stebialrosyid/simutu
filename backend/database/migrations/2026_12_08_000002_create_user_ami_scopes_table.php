<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('user_ami_scopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('auditee_type', ['institution', 'faculty', 'study_program', 'unit']);
            $table->unsignedBigInteger('auditee_id');
            $table->timestamps();
            $table->unique(['user_id', 'auditee_type', 'auditee_id'], 'user_ami_scope_unique');
            $table->index(['auditee_type', 'auditee_id'], 'user_ami_scope_auditee_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_ami_scopes');
    }
};
