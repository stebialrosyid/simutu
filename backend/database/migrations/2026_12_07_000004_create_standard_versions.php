<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('standard_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standard_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->enum('status', ['draft', 'active', 'archived'])->default('draft');
            $table->text('revision_reason')->nullable();
            $table->date('effective_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('activated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
            $table->unique(['standard_id', 'version_number'], 'standard_version_number_unique');
            $table->index(['standard_id', 'status'], 'standard_version_status_idx');
        });

        Schema::table('standards', function (Blueprint $table) {
            $table->unsignedBigInteger('active_version_id')->nullable()->after('version');
            $table->unsignedBigInteger('working_version_id')->nullable()->after('active_version_id');
            $table->index('active_version_id', 'standards_active_version_idx');
            $table->index('working_version_id', 'standards_working_version_idx');
        });

        Schema::table('standard_indicators', function (Blueprint $table) {
            $table->unsignedBigInteger('standard_version_id')->nullable()->after('standard_id');
        });

        DB::transaction(function () {
            DB::table('standards')->orderBy('id')->each(function ($standard) {
                $versionId = DB::table('standard_versions')->insertGetId([
                    'standard_id' => $standard->id,
                    'version_number' => max(1, (int) $standard->version),
                    'status' => $standard->status,
                    'effective_date' => $standard->effective_date,
                    'created_by' => $standard->created_by,
                    'activated_by' => null,
                    'activated_at' => null,
                    'created_at' => $standard->created_at,
                    'updated_at' => $standard->updated_at,
                ]);

                DB::table('standard_indicators')
                    ->where('standard_id', $standard->id)
                    ->update(['standard_version_id' => $versionId]);

                DB::table('standards')->where('id', $standard->id)->update([
                    'active_version_id' => $standard->status === 'draft' ? null : $versionId,
                    'working_version_id' => $standard->status === 'draft' ? $versionId : null,
                ]);
            });
        });

        Schema::table('standard_indicators', function (Blueprint $table) {
            $table->dropUnique('standard_indicators_standard_id_code_unique');
            $table->foreign('standard_version_id')->references('id')->on('standard_versions')->cascadeOnDelete();
            $table->unique(['standard_version_id', 'code'], 'standard_version_indicator_code_unique');
            $table->index(['standard_version_id', 'sort_order'], 'standard_version_indicator_order_idx');
        });

        Schema::table('standards', function (Blueprint $table) {
            $table->foreign('active_version_id')->references('id')->on('standard_versions')->nullOnDelete();
            $table->foreign('working_version_id')->references('id')->on('standard_versions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('standards', function (Blueprint $table) {
            $table->dropIndex('standards_active_version_idx');
            $table->dropIndex('standards_working_version_idx');
        });

        Schema::table('standard_indicators', function (Blueprint $table) {
            $table->dropForeign(['standard_version_id']);
            $table->dropUnique('standard_version_indicator_code_unique');
            $table->dropIndex('standard_version_indicator_order_idx');
            $table->dropColumn('standard_version_id');
            // Versioned indicators may share codes across revisions; do not recreate the old global unique index.
        });

        Schema::table('standards', function (Blueprint $table) {
            $table->dropColumn(['active_version_id', 'working_version_id']);
        });

        Schema::dropIfExists('standard_versions');
    }
};
