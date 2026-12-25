<?php

namespace App\Http\Controllers;

use App\Models\DailyReport;
use App\Models\MasterEquipment;
use App\Models\MasterPersonnel;
use App\Services\ExcelExportService;
use App\Services\GeminiParserService;
use App\Services\ReportComplianceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $selectedMonth = $request->input('month', now()->format('Y-m'));
        $reportDate    = trim((string) $request->input('report_date', ''));
        $supervisor    = $request->input('supervisor');
        $search        = $request->input('search');

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $reportDate)) {
            $reportDate = '';
        }

        $query = DailyReport::where('status', 'approved');

        if ($reportDate !== '') {
            $dtDate        = Carbon::createFromFormat('Y-m-d', $reportDate);
            $selectedMonth = $dtDate->format('Y-m');
            $query->whereDate('report_date', $dtDate->toDateString());
        } elseif ($selectedMonth && preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $dt = Carbon::createFromFormat('Y-m', $selectedMonth);
            $query->whereBetween('report_date', [
                $dt->copy()->startOfMonth()->toDateString(),
                $dt->copy()->endOfMonth()->toDateString(),
            ]);
        }

        if ($supervisor) {
            $query->where('supervisor', $supervisor);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('operator', 'like', "%{$search}%")
                  ->orWhere('foreman', 'like', "%{$search}%")
                  ->orWhere('no_equipment', 'like', "%{$search}%")
                  ->orWhere('sap_no', 'like', "%{$search}%")
                  ->orWhere('lokasi_kerja', 'like', "%{$search}%")
                  ->orWhere('job_description', 'like', "%{$search}%");
            });
        }

        $reports = $query->orderByDesc('report_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $supervisors = MasterPersonnel::where('role', 'supervisor')
            ->orderBy('full_name')
            ->pluck('full_name');

        $checkDate = trim((string) $request->input('check_date', ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkDate)) {
            if ($reportDate !== '') {
                $checkDate = $reportDate;
            } else {
                $monthQuery = DailyReport::where('status', 'approved');
                if ($selectedMonth && preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
                    $dt = Carbon::createFromFormat('Y-m', $selectedMonth);
                    $monthQuery->whereBetween('report_date', [
                        $dt->copy()->startOfMonth()->toDateString(),
                        $dt->copy()->endOfMonth()->toDateString(),
                    ]);
                }
                $latestInMonth = $monthQuery->max('report_date');
                $checkDate     = $latestInMonth
                    ? Carbon::parse($latestInMonth)->toDateString()
                    : now()->toDateString();
            }
        }

        $dailyCheckSummary = app(ReportComplianceService::class)->summarizeForDate($checkDate);

        return view('reports.index', compact(
            'reports',
            'selectedMonth',
            'reportDate',
            'supervisor',
            'search',
            'supervisors',
            'checkDate',
            'dailyCheckSummary'
        ));
    }

    public function queue()
    {
        $drafts = DailyReport::with('rawLog')
            ->where('status', 'draft')
            ->orderByDesc('created_at')
            ->get();

        $equipmentMap = MasterEquipment::orderBy('no_equipment')->pluck('equipment_name', 'no_equipment');

        return view('reports.queue', compact('drafts', 'equipmentMap'));
    }

    public function approveDraft(DailyReport $report)
    {
        $report->update([
            'status'       => 'approved',
            'needs_review' => false,
        ]);

        $dateStr = $report->report_date ? $report->report_date->toDateString() : null;
        $alerts  = $dateStr
            ? app(ReportComplianceService::class)->buildIncompleteAlertsForDates([$dateStr])
            : [];

        $redirect = back()->with('success', "Laporan unit {$report->no_equipment} ({$report->report_date->format('d/m/Y')}) telah disetujui masuk ke data resmi.");
        if (!empty($alerts)) {
            $redirect->with('compliance_alerts', $alerts);
        }

        return $redirect;
    }

    public function approveAllDrafts()
    {
        $draftDates = DailyReport::where('status', 'draft')
            ->pluck('report_date')
            ->filter()
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->values()
            ->all();

        $count = DailyReport::where('status', 'draft')->update([
            'status'       => 'approved',
            'needs_review' => false,
        ]);

        $alerts = !empty($draftDates)
            ? app(ReportComplianceService::class)->buildIncompleteAlertsForDates($draftDates)
            : [];

        $redirect = back()->with('success', "Berhasil menyetujui {$count} laporan dari antrean WhatsApp Bot.");
        if (!empty($alerts)) {
            $redirect->with('compliance_alerts', $alerts);
        }

        return $redirect;
    }

    public function create()
    {
        $report       = new DailyReport(['report_date' => now(), 'working' => '-', 'stand_by' => '-', 'non_billable' => '-']);
        $equipmentMap = MasterEquipment::orderBy('no_equipment')->pluck('equipment_name', 'no_equipment');
        $supervisors  = MasterPersonnel::where('role', 'supervisor')->orderBy('full_name')->pluck('full_name');
        $foremen      = MasterPersonnel::where('role', 'foreman')->orderBy('full_name')->pluck('full_name');
        $operators    = MasterPersonnel::where('role', 'operator')->orderBy('full_name')->pluck('full_name');

        return view('reports.form', compact('report', 'equipmentMap', 'supervisors', 'foremen', 'operators'));
    }

    public function store(Request $request, GeminiParserService $parser)
    {
        $data = $this->validateReport($request, $parser);
        $data['status'] = 'approved';
        $data['source'] = 'manual';

        DailyReport::create($data);

        $parsedDate = Carbon::parse($data['report_date']);
        $month      = $parsedDate->format('Y-m');
        $dateStr    = $parsedDate->toDateString();
        $alerts     = app(ReportComplianceService::class)->buildIncompleteAlertsForDates([$dateStr]);

        $redirect = redirect()->route('reports.index', ['month' => $month, 'check_date' => $dateStr])
            ->with('success', 'Laporan harian berhasil ditambahkan.');

        if (!empty($alerts)) {
            $redirect->with('compliance_alerts', $alerts);
        }

        return $redirect;
    }

    public function edit(DailyReport $report)
    {
        $equipmentMap = MasterEquipment::orderBy('no_equipment')->pluck('equipment_name', 'no_equipment');
        $supervisors  = MasterPersonnel::where('role', 'supervisor')->orderBy('full_name')->pluck('full_name');
        $foremen      = MasterPersonnel::where('role', 'foreman')->orderBy('full_name')->pluck('full_name');
        $operators    = MasterPersonnel::where('role', 'operator')->orderBy('full_name')->pluck('full_name');

        return view('reports.form', compact('report', 'equipmentMap', 'supervisors', 'foremen', 'operators'));
    }

    public function update(Request $request, DailyReport $report, GeminiParserService $parser)
    {
        $data = $this->validateReport($request, $parser);
        if ($request->boolean('approve_now')) {
            $data['status']       = 'approved';
            $data['needs_review'] = false;
            $data['review_note']  = null;
        }

        $report->update($data);

        if ($report->status === 'draft') {
            return redirect()->route('reports.queue')->with('success', 'Data laporan berhasil diperbarui.');
        }

        $parsedDate = Carbon::parse($data['report_date']);
        $month      = $parsedDate->format('Y-m');
        $dateStr    = $parsedDate->toDateString();
        $alerts     = app(ReportComplianceService::class)->buildIncompleteAlertsForDates([$dateStr]);

        $redirect = redirect()->route('reports.index', ['month' => $month, 'check_date' => $dateStr])
            ->with('success', 'Data laporan berhasil diperbarui.');

        if (!empty($alerts)) {
            $redirect->with('compliance_alerts', $alerts);
        }

        return $redirect;
    }

    public function destroy(DailyReport $report)
    {
        $report->delete();
        return back()->with('success', 'Baris laporan berhasil dihapus.');
    }

    public function exportExcel(Request $request, ExcelExportService $exporter)
    {
        $reportDate = trim((string) $request->input('report_date', ''));
        $supervisor = $request->input('supervisor');

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $reportDate)) {
            $result = $exporter->generateDailyReport($reportDate, $supervisor);
        } else {
            $monthParam = $request->input('month', now()->format('Y-m'));
            try {
                $dt = Carbon::createFromFormat('Y-m', $monthParam);
            } catch (\Throwable $e) {
                $dt = now();
            }

            $result = $exporter->generateMonthlyReport($dt->year, $dt->month, $supervisor);
        }

        return response()
            ->download($result['path'], $result['filename'])
            ->deleteFileAfterSend(true);
    }

    protected function validateReport(Request $request, GeminiParserService $parser): array
    {
        $validated = $request->validate([
            'report_date'           => 'required|date',
            'supervisor'            => 'required|string|max:150',
            'foreman'               => 'nullable|string|max:150',
            'sap_no'                => 'nullable|string|max:1000',
            'lokasi_kerja'          => 'nullable|string',
            'job_description'       => 'nullable|string',
            'operator'              => 'nullable|string|max:150',
            'equipment'             => 'nullable|string|max:255',
            'no_equipment'          => 'nullable|string|max:50',
            'progress_productivity' => 'nullable|string|max:50',
            'working_gps'           => 'nullable|string|max:30',
            'working'               => 'nullable|string|max:30',
            'work_ccms'             => 'nullable|string|max:30',
            'stand_by'              => 'nullable|string|max:30',
            'non_billable'          => 'nullable|string|max:30',
            'keterangan'            => 'nullable|string',
        ]);

        $validated['supervisor'] = strtoupper(trim($validated['supervisor']));
        $validated['foreman']    = strtoupper(trim((string) ($validated['foreman'] ?? '')));
        $validated['operator']   = strtoupper(trim((string) ($validated['operator'] ?? '')));

        if (str_contains($validated['supervisor'], 'OPERATOR SPARE')) {
            $validated['supervisor']            = 'OPERATOR SPARE';
            $validated['sap_no']                = '';
            $validated['no_equipment']          = '';
            $validated['equipment']             = '';
            $validated['progress_productivity'] = '';
            $validated['working']               = '';
            $validated['stand_by']              = '';
            $validated['non_billable']          = '';
            return $validated;
        }

        $equipMap                  = MasterEquipment::pluck('equipment_name', 'no_equipment')->toArray();
        $validated['no_equipment'] = $parser->resolveEquipmentCode((string) ($validated['no_equipment'] ?? ''), $equipMap);

        if ($validated['no_equipment'] === '-') {
            $validated['equipment'] = '-';
        } elseif (empty($validated['equipment']) && isset($equipMap[$validated['no_equipment']])) {
            $validated['equipment'] = $equipMap[$validated['no_equipment']];
        }

        $validated['sap_no']                = $parser->normalizeSap($validated['sap_no'] ?? '');
        $validated['progress_productivity'] = $parser->normalizeProgress($validated['progress_productivity'] ?? '-', (string) ($validated['job_description'] ?? ''));
        $validated['working']               = $parser->normalizeHour($validated['working'] ?? '-');
        $validated['stand_by']              = $parser->normalizeHour($validated['stand_by'] ?? '-');
        $validated['non_billable']          = $parser->normalizeHour($validated['non_billable'] ?? '-');

        return $validated;
    }
}
