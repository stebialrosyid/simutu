<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('standards', function (Blueprint $table) {
            $table->string('source_type', 30)->default('institutional')->after('category');
            $table->string('source_name', 200)->nullable()->after('source_type');
            $table->string('reference_code', 100)->nullable()->after('source_name');
            $table->index(['institution_id', 'source_type']);
        });

        Schema::create('standard_indicator_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standard_indicator_id')->constrained('standard_indicators')->cascadeOnDelete();
            $table->string('source_type', 30);
            $table->string('source_name', 200)->nullable();
            $table->string('reference_code', 100);
            $table->string('reference_title', 500)->nullable();
            $table->string('study_program_code', 50)->nullable();
            $table->timestamps();
            $table->unique(
                ['standard_indicator_id', 'source_type', 'reference_code', 'study_program_code'],
                'std_indicator_mapping_unique'
            );
            $table->index(['source_type', 'reference_code'], 'std_mapping_source_ref_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standard_indicator_mappings');
        Schema::table('standards', function (Blueprint $table) {
            $table->dropIndex(['institution_id', 'source_type']);
            $table->dropColumn(['source_type', 'source_name', 'reference_code']);
        });
    }
};
