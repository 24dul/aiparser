<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_reports', function (Blueprint $table) {
            $table->text('sap_no')->nullable()->change();
            $table->string('working', 30)->nullable()->default('-')->change();
            $table->string('stand_by', 30)->nullable()->default('-')->change();
            $table->string('non_billable', 30)->nullable()->default('-')->change();

            if (!Schema::hasColumn('daily_reports', 'review_note')) {
                $table->text('review_note')->nullable()->after('needs_review');
            }
        });
    }

    public function down(): void
    {
        Schema::table('daily_reports', function (Blueprint $table) {
            if (Schema::hasColumn('daily_reports', 'review_note')) {
                $table->dropColumn('review_note');
            }
            $table->string('sap_no', 50)->nullable()->change();
        });
    }
};
