<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('institutions', function (Blueprint $t) {
  $t->id(); $t->string('name',200); $t->string('institution_code',50)->nullable()->unique();
  $t->text('address')->nullable(); $t->string('email',150)->nullable(); $t->string('phone',30)->nullable(); $t->string('logo')->nullable(); $t->timestamps();
 });}
 public function down(): void { Schema::dropIfExists('institutions'); }
};
