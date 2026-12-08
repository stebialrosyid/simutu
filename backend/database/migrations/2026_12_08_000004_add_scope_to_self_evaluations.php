<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('self_evaluations', function (Blueprint $table) {
            $table->enum('scope_type', ['institution', 'faculty', 'study_program', 'unit'])
                ->default('institution')
                ->after('institution_id');
            $table->unsignedBigInteger('scope_id')->nullable()->after('scope_type');
            $table->index(['scope_type', 'scope_id'], 'self_evaluations_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::table('self_evaluations', function (Blueprint $table) {
            $table->dropIndex('self_evaluations_scope_idx');
            $table->dropColumn(['scope_type', 'scope_id']);
        });
    }
};
