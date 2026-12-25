<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_equipments', function (Blueprint $table) {
            $table->id();
            $table->string('no_equipment', 50)->unique();
            $table->string('equipment_name', 255);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_equipments');
    }
};
