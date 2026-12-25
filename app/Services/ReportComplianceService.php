<?php

namespace App\Services;

use App\Models\DailyReport;
use App\Models\MasterEquipment;
use App\Models\MasterPersonnel;
use Illuminate\Support\Collection;

class ReportComplianceService
{
    /**
     * Build existing DB coverage map grouped by Y-m-d date for supervisors and equipment codes.
     *
     * @param  array<int, string>  $dates
     * @return array<string, array{supervisors: array<string, array{approved: int, draft: int}>, equipments: array<string, array{approved: int, draft: int}>}>
     */
    public function getDbCoverageByDates(array $dates): array
    {
        $cleanDates = array_values(array_unique(array_filter(array_map(function ($date) {
            $trimmed = trim((string) $date);
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) ? $trimmed : null;
        }, $dates))));

        $coverage = [];
        foreach ($cleanDates as $d) {
            $coverage[$d] = [
                'supervisors' => [],
                'equipments'  => [],
            ];
        }

        if (empty($cleanDates)) {
            return $coverage;
        }

        $rows = DailyReport::where(function ($query) use ($cleanDates) {
            foreach ($cleanDates as $d) {
                $query->orWhereDate('report_date', $d);
            }
        })->get(['report_date', 'supervisor', 'no_equipment', 'status']);

        foreach ($rows as $row) {
            $dateKey = $row->report_date ? $row->report_date->format('Y-m-d') : null;
            if (!$dateKey || !isset($coverage[$dateKey])) {
                continue;
            }

            $statusKey = $row->status === 'draft' ? 'draft' : 'approved';

            $sup = strtoupper(trim((string) $row->supervisor));
            if ($sup !== '' && !str_contains($sup, 'OPERATOR SPARE')) {
                $coverage[$dateKey]['supervisors'][$sup] ??= ['approved' => 0, 'draft' => 0];
                $coverage[$dateKey]['supervisors'][$sup][$statusKey]++;
            }

            $eq = strtoupper(trim((string) $row->no_equipment));
            if ($eq !== '' && $eq !== '-' && $eq !== '[CEK MANUAL]') {
                $coverage[$dateKey]['equipments'][$eq] ??= ['approved' => 0, 'draft' => 0];
                $coverage[$dateKey]['equipments'][$eq][$statusKey]++;
            }
        }

        return $coverage;
    }

    /**
     * Summarize supervisor and equipment reporting compliance for a single date.
     *
     * @return array{
     *     date: string,
     *     supervisors: array{total: int, reported_count: int, missing_count: int, items: Collection},
     *     equipments: array{total: int, reported_count: int, missing_count: int, items: Collection}
     * }
     */
    public function summarizeForDate(string $date): array
    {
        $coverage = $this->getDbCoverageByDates([$date]);
        $dayCov   = $coverage[$date] ?? ['supervisors' => [], 'equipments' => []];

        $masterSupervisors = MasterPersonnel::where('role', 'supervisor')
            ->orderBy('full_name')
            ->pluck('full_name');

        $supervisorItems = $masterSupervisors->map(function ($name) use ($dayCov) {
            $key      = strtoupper(trim((string) $name));
            $counts   = $dayCov['supervisors'][$key] ?? ['approved' => 0, 'draft' => 0];
            $reported = ($counts['approved'] + $counts['draft']) > 0;

            return [
                'name'     => $key,
                'approved' => $counts['approved'],
                'draft'    => $counts['draft'],
                'reported' => $reported,
            ];
        });

        $masterEquipments = MasterEquipment::orderBy('no_equipment')
            ->get(['no_equipment', 'equipment_name']);

        $equipmentItems = $masterEquipments->map(function ($eq) use ($dayCov) {
            $code     = strtoupper(trim((string) $eq->no_equipment));
            $counts   = $dayCov['equipments'][$code] ?? ['approved' => 0, 'draft' => 0];
            $reported = ($counts['approved'] + $counts['draft']) > 0;

            return [
                'no_equipment'   => $code,
                'equipment_name' => (string) $eq->equipment_name,
                'approved'       => $counts['approved'],
                'draft'          => $counts['draft'],
                'reported'       => $reported,
            ];
        });

        $supReported  = $supervisorItems->where('reported', true)->count();
        $eqReported   = $equipmentItems->where('reported', true)->count();
        $missingUnits = $equipmentItems->where('reported', false)->values()->map(fn ($item) => [
            'no_equipment'   => $item['no_equipment'],
            'equipment_name' => $item['equipment_name'],
        ])->all();
        $missingSups  = $supervisorItems->where('reported', false)->pluck('name')->values()->all();

        $formattedDate = \Carbon\Carbon::parse($date)->format('d/m/Y');

        return [
            'date' => $date,
            'supervisors' => [
                'total'          => $supervisorItems->count(),
                'reported_count' => $supReported,
                'missing_count'  => $supervisorItems->count() - $supReported,
                'items'          => $supervisorItems,
            ],
            'equipments' => [
                'total'          => $equipmentItems->count(),
                'reported_count' => $eqReported,
                'missing_count'  => $equipmentItems->count() - $eqReported,
                'items'          => $equipmentItems,
            ],
            'wa_text' => $this->formatWaReminderText(
                $formattedDate,
                $eqReported,
                $equipmentItems->count(),
                $missingUnits,
                $missingSups
            ),
        ];
    }

    /**
     * Build notification payloads for dates that still have missing equipments after save/approve.
     *
     * @param  array<int, string>  $dates
     * @return array<int, array<string, mixed>>
     */
    public function buildIncompleteAlertsForDates(array $dates): array
    {
        $cleanDates = array_values(array_unique(array_filter(array_map(function ($date) {
            $trimmed = trim((string) $date);
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) ? $trimmed : null;
        }, $dates))));

        sort($cleanDates);

        $alerts = [];
        foreach ($cleanDates as $date) {
            $summary = $this->summarizeForDate($date);
            if ($summary['equipments']['total'] === 0 || $summary['equipments']['missing_count'] === 0) {
                continue;
            }

            $missingUnits = $summary['equipments']['items']
                ->where('reported', false)
                ->values()
                ->map(fn ($item) => [
                    'no_equipment'   => $item['no_equipment'],
                    'equipment_name' => $item['equipment_name'],
                ])
                ->all();

            $missingSups = $summary['supervisors']['items']
                ->where('reported', false)
                ->pluck('name')
                ->values()
                ->all();

            $alerts[] = [
                'date'               => $date,
                'formatted_date'     => \Carbon\Carbon::parse($date)->format('d/m/Y'),
                'reported_units'     => $summary['equipments']['reported_count'],
                'total_units'        => $summary['equipments']['total'],
                'missing_unit_count' => $summary['equipments']['missing_count'],
                'missing_units'      => $missingUnits,
                'missing_sup_count'  => $summary['supervisors']['missing_count'],
                'missing_sups'       => $missingSups,
                'wa_text'            => $summary['wa_text'],
            ];
        }

        return $alerts;
    }

    /**
     * Format a WhatsApp-ready reminder message listing missing units and supervisors.
     *
     * @param  array<int, array{no_equipment: string, equipment_name: string}>  $missingUnits
     * @param  array<int, string>  $missingSups
     */
    public function formatWaReminderText(
        string $formattedDate,
        int $reportedUnits,
        int $totalUnits,
        array $missingUnits,
        array $missingSups
    ): string {
        $lines = [
            "*Info Kelengkapan Daily Report ({$formattedDate})*",
            "Unit terlapor: {$reportedUnits}/{$totalUnits}",
        ];

        if (!empty($missingUnits)) {
            $lines[] = '*Unit belum lapor (' . count($missingUnits) . '):*';
            foreach ($missingUnits as $unit) {
                $lines[] = "- {$unit['no_equipment']} ({$unit['equipment_name']})";
            }
        }

        if (!empty($missingSups)) {
            $lines[] = '';
            $lines[] = '*Supervisor belum lapor (' . count($missingSups) . '):* ' . implode(', ', $missingSups);
        }

        return implode("\n", $lines);
    }
}
