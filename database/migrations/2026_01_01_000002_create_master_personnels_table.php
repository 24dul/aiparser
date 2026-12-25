<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_personnels', function (Blueprint $table) {
            $table->id();
            $table->string('badge_no', 50)->nullable();
            $table->string('full_name', 150);
            $table->enum('role', ['supervisor', 'foreman', 'operator'])->index();
            $table->string('job_title', 150)->nullable();
            $table->string('default_equipment', 50)->nullable();
            $table->timestamps();

            $table->unique(['full_name', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_personnels');
    }
};
