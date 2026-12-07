<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('faculties', function(Blueprint $t){$t->id();$t->foreignId('institution_id')->constrained()->cascadeOnDelete();$t->string('code',30);$t->string('name',150);$t->timestamps();$t->unique(['institution_id','code']);});
  Schema::create('study_programs', function(Blueprint $t){$t->id();$t->foreignId('faculty_id')->constrained()->cascadeOnDelete();$t->string('code',30);$t->string('name',150);$t->string('degree_level',20)->nullable();$t->string('accreditation_status',50)->nullable();$t->timestamps();$t->unique(['faculty_id','code']);});
  Schema::create('units', function(Blueprint $t){$t->id();$t->foreignId('institution_id')->constrained()->cascadeOnDelete();$t->string('code',30);$t->string('name',150);$t->string('unit_type',50)->nullable();$t->timestamps();$t->unique(['institution_id','code']);});
  Schema::create('academic_years', function(Blueprint $t){$t->id();$t->string('name',20)->unique();$t->date('start_date');$t->date('end_date');$t->boolean('is_active')->default(false);$t->timestamps();});
 }
 public function down(): void {Schema::dropIfExists('academic_years');Schema::dropIfExists('units');Schema::dropIfExists('study_programs');Schema::dropIfExists('faculties');}
};
