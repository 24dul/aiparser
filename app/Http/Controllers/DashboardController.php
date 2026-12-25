<?php

namespace App\Http\Controllers;

use App\Models\DailyReport;
use App\Models\MasterEquipment;
use App\Models\MasterPersonnel;
use App\Services\ReportComplianceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $selectedMonth = $request->input('month', now()->format('Y-m'));
        try {
            $dateObj = Carbon::createFromFormat('Y-m', $selectedMonth);
        } catch (\Throwable $e) {
            $dateObj = now();
            $selectedMonth = $dateObj->format('Y-m');
        }

        $start = $dateObj->copy()->startOfMonth()->toDateString();
        $end   = $dateObj->copy()->endOfMonth()->toDateString();

        $monthlyQuery = DailyReport::where('status', 'approved')
            ->whereBetween('report_date', [$start, $end]);

        $totalReports = (clone $monthlyQuery)->count();
        $approvedRows = (clone $monthlyQuery)->orderBy('report_date')->get(['working', 'stand_by', 'non_billable', 'report_date', 'equipment']);

        $totalWorkingHours = $approvedRows->sum(fn ($r) => is_numeric($r->working) ? (float) $r->working : 0);
        $totalStandbyHours = $approvedRows->sum(fn ($r) => is_numeric($r->stand_by) ? (float) $r->stand_by : 0);
        $pendingWaCount    = DailyReport::where('status', 'draft')->count();

        $totalEquipments = MasterEquipment::count();
        $totalOperators  = MasterPersonnel::where('role', 'operator')->count();

        $dailyStats = $approvedRows->groupBy(fn ($r) => $r->report_date->format('d M'))
            ->map(function ($group) {
                return [
                    'count'   => $group->count(),
                    'working' => $group->sum(fn ($r) => is_numeric($r->working) ? (float) $r->working : 0),
                ];
            });

        $equipmentStats = $approvedRows->groupBy(fn ($r) => $r->equipment ?: 'Lainnya')
            ->map(fn ($g) => $g->count())
            ->sortDesc()
            ->take(8);

        $recentReports = (clone $monthlyQuery)
            ->orderByDesc('report_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $checkDate = trim((string) $request->input('check_date', ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkDate)) {
            $latestInMonth = (clone $monthlyQuery)->max('report_date');
            $checkDate     = $latestInMonth
                ? Carbon::parse($latestInMonth)->toDateString()
                : now()->toDateString();
        }

        $compliance = app(ReportComplianceService::class)->summarizeForDate($checkDate);

        return view('dashboard', compact(
            'selectedMonth',
            'dateObj',
            'totalReports',
            'totalWorkingHours',
            'totalStandbyHours',
            'pendingWaCount',
            'totalEquipments',
            'totalOperators',
            'dailyStats',
            'equipmentStats',
            'recentReports',
            'checkDate',
            'compliance'
        ));
    }
}
