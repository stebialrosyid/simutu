<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('roles',function(Blueprint $t){$t->id();$t->string('name',100)->unique();$t->text('description')->nullable();$t->timestamps();});
  Schema::create('permissions',function(Blueprint $t){$t->id();$t->string('name',150)->unique();$t->text('description')->nullable();$t->timestamps();});
  Schema::create('user_roles',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->foreignId('role_id')->constrained()->cascadeOnDelete();$t->timestamps();$t->unique(['user_id','role_id']);});
  Schema::create('role_permissions',function(Blueprint $t){$t->id();$t->foreignId('role_id')->constrained()->cascadeOnDelete();$t->foreignId('permission_id')->constrained()->cascadeOnDelete();$t->timestamps();$t->unique(['role_id','permission_id']);});
  Schema::create('user_unit_assignments',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();$t->foreignId('study_program_id')->nullable()->constrained()->nullOnDelete();$t->string('position_name',100)->nullable();$t->timestamps();});
 }
 public function down(): void {Schema::dropIfExists('user_unit_assignments');Schema::dropIfExists('role_permissions');Schema::dropIfExists('user_roles');Schema::dropIfExists('permissions');Schema::dropIfExists('roles');}
};
