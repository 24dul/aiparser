<?php

namespace App\Http\Controllers;

use App\Models\DailyReport;
use App\Models\MasterEquipment;
use App\Models\MasterPersonnel;
use App\Models\RawReportLog;
use App\Services\GeminiParserService;
use App\Services\ReportComplianceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AiParserController extends Controller
{
    public function index()
    {
        $recentLogs = RawReportLog::orderByDesc('id')->limit(8)->get();
        $hasApiKey  = !empty(config('gemini.api_key'));

        return view('ai.index', compact('recentLogs', 'hasApiKey'));
    }

    public function parse(Request $request, GeminiParserService $parser)
    {
        $request->validate([
            'raw_text' => 'required|string|min:10',
        ], [
            'raw_text.required' => 'Silakan tempel (paste) teks chat laporan supervisor terlebih dahulu.',
            'raw_text.min'      => 'Teks terlalu pendek untuk diproses AI.',
        ]);

        $rawText = $request->input('raw_text');

        try {
            $parsedRows = $parser->parse($rawText);

            $log = RawReportLog::create([
                'source'            => 'ai_paste',
                'sender_info'       => 'Web Smart Paste',
                'raw_text'          => $rawText,
                'parsed_rows_count' => count($parsedRows),
                'status'            => 'success',
            ]);

            return $this->renderStagingView($parsedRows, $log->id, $rawText);
        } catch (\Throwable $e) {
            RawReportLog::create([
                'source'        => 'ai_paste',
                'sender_info'   => 'Web Smart Paste',
                'raw_text'      => $rawText,
                'status'        => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function storeBatch(Request $request, GeminiParserService $parser)
    {
        $rows     = array_values((array) $request->input('rows', []));
        $rawLogId = $request->input('raw_log_id');

        $validator = Validator::make(['rows' => $rows], [
            'rows'               => 'required|array|min:1',
            'rows.*.report_date' => 'required|date',
            'rows.*.supervisor'  => 'required|string|max:150',
        ], [
            'rows.required'               => 'Tidak ada baris laporan untuk disimpan.',
            'rows.*.report_date.required' => 'Tanggal pada setiap baris wajib diisi.',
            'rows.*.supervisor.required'  => 'Supervisor pada setiap baris wajib diisi.',
        ]);

        if ($validator->fails()) {
            $rawText = '';
            if ($rawLogId) {
                $rawText = (string) (RawReportLog::find($rawLogId)?->raw_text ?? '');
            }

            $stagingRows = array_map(function ($r) {
                return array_merge([
                    'report_date'           => '',
                    'supervisor'            => '',
                    'foreman'               => '',
                    'sap_no'                => '',
                    'lokasi_kerja'          => '',
                    'job_description'       => '',
                    'operator'              => '',
                    'equipment'             => '',
                    'no_equipment'          => '',
                    'progress_productivity' => '-',
                    'working'               => '-',
                    'stand_by'              => '-',
                    'non_billable'          => '-',
                    'keterangan'            => '',
                    'needs_review'          => false,
                    'review_note'           => '',
                ], is_array($r) ? $r : []);
            }, $rows);

            return $this->renderStagingView($stagingRows, $rawLogId, $rawText)
                ->withErrors($validator);
        }

        $equipMap    = MasterEquipment::pluck('equipment_name', 'no_equipment')->toArray();
        $savedCount  = 0;
        $targetMonth = null;
        $savedDates  = [];

        DB::transaction(function () use ($rows, $rawLogId, $equipMap, $parser, &$savedCount, &$targetMonth, &$savedDates) {
            foreach ($rows as $r) {
                $supervisor = strtoupper(trim((string) ($r['supervisor'] ?? '')));
                $isSpare    = str_contains($supervisor, 'OPERATOR SPARE');

                if (!empty($r['report_date'])) {
                    try {
                        $parsedDate = Carbon::parse($r['report_date']);
                        $savedDates[] = $parsedDate->toDateString();
                        if ($targetMonth === null) {
                            $targetMonth = $parsedDate->format('Y-m');
                        }
                    } catch (\Throwable $e) {
                        // abaikan format tanggal tidak valid
                    }
                }

                if ($isSpare) {
                    DailyReport::create([
                        'raw_log_id'            => $rawLogId ?: null,
                        'report_date'           => $r['report_date'],
                        'supervisor'            => 'OPERATOR SPARE',
                        'foreman'               => '',
                        'sap_no'                => '',
                        'lokasi_kerja'          => '',
                        'job_description'       => '',
                        'operator'              => strtoupper(trim((string) ($r['operator'] ?? ''))),
                        'equipment'             => '',
                        'no_equipment'          => '',
                        'progress_productivity' => '',
                        'working_gps'           => null,
                        'working'               => '',
                        'work_ccms'             => null,
                        'stand_by'              => '',
                        'non_billable'          => '',
                        'keterangan'            => trim((string) ($r['keterangan'] ?? '')) ?: null,
                        'status'                => 'approved',
                        'source'                => 'ai_paste',
                        'needs_review'          => false,
                        'review_note'           => null,
                    ]);
                    $savedCount++;
                    continue;
                }

                $noEq   = $parser->resolveEquipmentCode((string) ($r['no_equipment'] ?? ''), $equipMap);
                $eqName = trim((string) ($r['equipment'] ?? ''));
                if ($noEq === '-') {
                    $eqName = '-';
                } elseif (isset($equipMap[$noEq])) {
                    $eqName = $equipMap[$noEq];
                }

                DailyReport::create([
                    'raw_log_id'            => $rawLogId ?: null,
                    'report_date'           => $r['report_date'],
                    'supervisor'            => $supervisor,
                    'foreman'               => strtoupper(trim((string) ($r['foreman'] ?? ''))),
                    'sap_no'                => $parser->normalizeSap($r['sap_no'] ?? ''),
                    'lokasi_kerja'          => trim((string) ($r['lokasi_kerja'] ?? '')),
                    'job_description'       => trim((string) ($r['job_description'] ?? '')),
                    'operator'              => strtoupper(trim((string) ($r['operator'] ?? ''))),
                    'equipment'             => $eqName,
                    'no_equipment'          => $noEq,
                    'progress_productivity' => $parser->normalizeProgress($r['progress_productivity'] ?? '-', (string) ($r['job_description'] ?? '')),
                    'working_gps'           => trim((string) ($r['working_gps'] ?? '')) ?: null,
                    'working'               => $parser->normalizeHour($r['working'] ?? '-'),
                    'work_ccms'             => trim((string) ($r['work_ccms'] ?? '')) ?: null,
                    'stand_by'              => $parser->normalizeHour($r['stand_by'] ?? '-'),
                    'non_billable'          => $parser->normalizeHour($r['non_billable'] ?? '-'),
                    'keterangan'            => trim((string) ($r['keterangan'] ?? '')) ?: null,
                    'status'                => 'approved',
                    'source'                => 'ai_paste',
                    'needs_review'          => false,
                    'review_note'           => null,
                ]);
                $savedCount++;
            }
        });

        $routeParams = $targetMonth ? ['month' => $targetMonth] : [];
        $uniqueDates = array_values(array_unique($savedDates));
        if (!empty($uniqueDates)) {
            $routeParams['check_date'] = $uniqueDates[0];
        }

        $alerts   = app(ReportComplianceService::class)->buildIncompleteAlertsForDates($uniqueDates);
        $redirect = redirect()->route('reports.index', $routeParams)
            ->with('success', "Berhasil menyimpan {$savedCount} baris laporan ke database MySQL!");

        if (!empty($alerts)) {
            $redirect->with('compliance_alerts', $alerts);
        }

        return $redirect;
    }

    protected function renderStagingView(array $parsedRows, $rawLogId, string $rawText)
    {
        $equipmentMap = MasterEquipment::orderBy('no_equipment')->pluck('equipment_name', 'no_equipment');
        $supervisors  = MasterPersonnel::where('role', 'supervisor')->orderBy('full_name')->pluck('full_name');
        $foremen      = MasterPersonnel::where('role', 'foreman')->orderBy('full_name')->pluck('full_name');
        $operators    = MasterPersonnel::where('role', 'operator')->orderBy('full_name')->pluck('full_name');

        $batchDates = collect($parsedRows)
            ->pluck('report_date')
            ->filter(fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($d)))
            ->unique()
            ->values()
            ->all();

        $dbCoverageByDate = app(ReportComplianceService::class)->getDbCoverageByDates($batchDates);

        return view('ai.staging', [
            'parsedRows'       => $parsedRows,
            'rawLogId'         => $rawLogId,
            'rawText'          => $rawText,
            'equipmentMap'     => $equipmentMap,
            'supervisors'      => $supervisors,
            'foremen'          => $foremen,
            'operators'        => $operators,
            'dbCoverageByDate' => $dbCoverageByDate,
        ]);
    }
}
