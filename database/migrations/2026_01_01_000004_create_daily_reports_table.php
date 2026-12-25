<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('raw_log_id')->nullable()->constrained('raw_report_logs')->nullOnDelete();
            $table->date('report_date')->index();
            $table->string('supervisor', 150)->index();
            $table->string('foreman', 150)->nullable();
            $table->string('sap_no', 50)->nullable();
            $table->text('lokasi_kerja')->nullable();
            $table->text('job_description')->nullable();
            $table->string('operator', 150)->nullable()->index();
            $table->string('equipment', 255)->nullable();
            $table->string('no_equipment', 50)->nullable()->index();
            $table->string('progress_productivity', 50)->nullable();
            $table->string('working_gps', 30)->nullable();
            $table->string('working', 30)->default('-');
            $table->string('work_ccms', 30)->nullable();
            $table->string('stand_by', 30)->default('-');
            $table->string('non_billable', 30)->default('-');
            $table->text('keterangan')->nullable();
            $table->enum('status', ['draft', 'approved'])->default('approved')->index();
            $table->enum('source', ['manual', 'ai_paste', 'whatsapp_bot'])->default('manual');
            $table->boolean('needs_review')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_reports');
    }
};
