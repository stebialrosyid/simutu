<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('standards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('title', 200);
            $table->string('category', 100)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->enum('status', ['draft', 'active', 'archived'])->default('draft');
            $table->date('effective_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['institution_id', 'code']);
            $table->index(['institution_id', 'status']);
        });

        Schema::create('standard_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standard_id')->constrained()->cascadeOnDelete();
            $table->string('code', 50);
            $table->text('statement');
            $table->text('target')->nullable();
            $table->string('measurement_unit', 80)->nullable();
            $table->boolean('evidence_required')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['standard_id', 'code']);
            $table->index(['standard_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standard_indicators');
        Schema::dropIfExists('standards');
    }
};
