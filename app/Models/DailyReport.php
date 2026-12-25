<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyReport extends Model
{
    protected $table = 'daily_reports';

    protected $fillable = [
        'raw_log_id',
        'report_date',
        'supervisor',
        'foreman',
        'sap_no',
        'lokasi_kerja',
        'job_description',
        'operator',
        'equipment',
        'no_equipment',
        'progress_productivity',
        'working_gps',
        'working',
        'work_ccms',
        'stand_by',
        'non_billable',
        'keterangan',
        'status',
        'source',
        'needs_review',
        'review_note',
    ];

    protected $casts = [
        'report_date' => 'date',
        'needs_review' => 'boolean',
    ];

    public function rawLog(): BelongsTo
    {
        return $this->belongsTo(RawReportLog::class, 'raw_log_id');
    }

    public function getFormattedProgressAttribute(): string
    {
        $val = trim((string) $this->progress_productivity);
        if ($val === '' || $val === '-') {
            return '-';
        }
        if (is_numeric($val)) {
            $num = (float) $val;
            if ($num > 0 && $num <= 1.0) {
                return rtrim(rtrim(number_format($num * 100, 2, '.', ''), '0'), '.') . '%';
            }
        }
        return $val;
    }
}
