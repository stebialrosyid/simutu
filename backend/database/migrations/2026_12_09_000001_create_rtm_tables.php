<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rtm_meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->string('code', 40);
            $table->string('title', 200);
            $table->string('academic_year', 20)->nullable();
            $table->date('meeting_date');
            $table->string('location', 200)->nullable();
            $table->enum('status', ['draft', 'scheduled', 'held', 'approved', 'closed'])->default('draft');
            $table->text('agenda')->nullable();
            $table->longText('minutes')->nullable();
            $table->longText('conclusion')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['institution_id', 'code']);
            $table->index(['institution_id', 'meeting_date']);
            $table->index('status');
        });

        Schema::create('rtm_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rtm_meeting_id')->constrained('rtm_meetings')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 160);
            $table->string('position', 160)->nullable();
            $table->enum('attendance', ['invited', 'present', 'absent'])->default('invited');
            $table->timestamps();
            $table->index(['rtm_meeting_id', 'attendance']);
        });

        Schema::create('rtm_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rtm_meeting_id')->constrained('rtm_meetings')->cascadeOnDelete();
            $table->foreignId('ami_finding_id')->nullable()->constrained('ami_findings')->nullOnDelete();
            $table->string('title', 200);
            $table->text('decision');
            $table->text('description')->nullable();
            $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->enum('status', ['planned', 'in_progress', 'completed', 'verified', 'cancelled'])->default('planned');
            $table->text('progress_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['rtm_meeting_id', 'status']);
            $table->index(['responsible_user_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rtm_actions');
        Schema::dropIfExists('rtm_participants');
        Schema::dropIfExists('rtm_meetings');
    }
};
