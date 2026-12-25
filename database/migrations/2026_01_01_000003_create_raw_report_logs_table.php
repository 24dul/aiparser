<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_report_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('source', ['ai_paste', 'whatsapp_bot'])->default('ai_paste');
            $table->string('sender_info', 150)->nullable();
            $table->longText('raw_text');
            $table->unsignedInteger('parsed_rows_count')->default(0);
            $table->enum('status', ['success', 'failed'])->default('success');
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_report_logs');
    }
};
