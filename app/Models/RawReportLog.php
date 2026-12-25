<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RawReportLog extends Model
{
    protected $table = 'raw_report_logs';

    protected $fillable = [
        'source',
        'sender_info',
        'raw_text',
        'parsed_rows_count',
        'status',
        'error_message',
    ];

    public function dailyReports(): HasMany
    {
        return $this->hasMany(DailyReport::class, 'raw_log_id');
    }
}
