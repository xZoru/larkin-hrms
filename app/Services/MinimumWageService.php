<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\MinimumWageRate;
use Carbon\Carbon;

/**
 * PNG national minimum wage compliance for payroll.
 *
 * Rates are effective-dated (minimum_wage_rates table). A fortnight that
 * spans a rate change is split into date segments, the employee's regular
 * hours are allocated to each segment from the daily attendance logs, and
 * each segment is topped up to the minimum that applied on those dates.
 *
 * Scope (agreed):
 *  - National employees only. Expatriates are never assessed.
 *  - Regular hours only. Overtime, Sunday and holiday pay are not changed;
 *    an affected employee with those hours is flagged for review.
 *  - The employee's own rate / salary history is never changed here.
 *
 * The result is stored on the payroll item (details.minimum_wage) so the
 * summary, approval review and payslip show exactly what was calculated.
 */
class MinimumWageService
{
    public const STATUS_ADJUSTED = 'ADJUSTED';
    public const STATUS_UNCHANGED = 'UNCHANGED';
    public const STATUS_REVIEW = 'REVIEW REQUIRED';

    /**
     * Attendance types excluded from worked hours. Mirrors
     * AttendanceController::updateSummary so the split matches the summary.
     */
    private const NON_WORK_TYPES = ['Annual Leave', 'Leave Without Pay', 'Absent'];

    private const EPSILON = 0.01;

    /**
     * Assess one employee for one fortnight.
     *
     * @param  array{regular: float, overtime: float, sunday: float, holiday: float}  $hours
     *         Hours exactly as payroll uses them (from the attendance summary).
     * @param  float  $employeeRate  The exact hourly rate payroll uses for basic pay.
     * @return array|null  null when the employee is not assessed (expatriate,
     *                     or no minimum wage rates configured).
     */
    public function assess(Employee $employee, string $fortnight, array $hours, float $employeeRate): ?array
    {
        if (!$employee->isNational()) {
            return null;
        }

        $period = FortnightService::period($fortnight);
        $segments = self::segmentsForPeriod($period['start'], $period['end'], $this->rates());

        if ($segments === []) {
            return null;
        }

        $regularHours = (float) ($hours['regular'] ?? 0);
        $otherHours = (float) ($hours['overtime'] ?? 0) + (float) ($hours['sunday'] ?? 0) + (float) ($hours['holiday'] ?? 0);
        $highestMinimum = max(array_column($segments, 'minimum_rate'));
        $affected = $employeeRate < $highestMinimum;
        $reasons = [];

        if ($employeeRate <= 0) {
            return $this->result(self::STATUS_REVIEW, ['No hourly rate or salary is recorded for this employee.'],
                $employeeRate, $regularHours, self::emptySegments($segments), $segments);
        }

        $logs = AttendanceLog::where('employee_id', $employee->id)
            ->where('fortnight_number', $fortnight)
            ->orderBy('date')
            ->get();

        $exempt = $employee->isSundayOvertimeExempt();
        $pool = [];
        $hasDraft = false;
        foreach ($logs as $log) {
            if (in_array($log->attendance_type ?? 'Work', self::NON_WORK_TYPES, true)) {
                continue;
            }
            // Sunday premium hours are a separate bucket (same rule as the summary).
            if ($log->is_sunday && !$log->is_holiday && !$exempt) {
                continue;
            }
            $date = Carbon::parse($log->date)->toDateString();
            $pool[$date] = ($pool[$date] ?? 0) + (float) $log->hours_worked;
            if ((float) $log->hours_worked > 0 && ($log->timesheet_status ?? 'Draft') === 'Draft') {
                $hasDraft = true;
            }
        }

        $allocation = self::allocateRegularHours($pool, $regularHours, (float) ($hours['overtime'] ?? 0), $segments);

        if ($allocation === null) {
            $segmentHours = self::emptySegments($segments);
            if ($affected) {
                $reasons[] = 'Regular hours could not be matched to dates in the timesheet, so no adjustment was calculated.';
            }
        } else {
            $segmentHours = $allocation['segments'];
            if ($affected && !$allocation['reconciled']) {
                $reasons[] = 'Timesheet daily hours do not match the attendance summary (manual override?). Hours were split across dates proportionally.';
            }
        }

        if ($affected && $hasDraft) {
            $reasons[] = 'Timesheet is not finalized; adjustment uses draft hours.';
        }
        if ($affected && $otherHours > 0) {
            $reasons[] = sprintf(
                'Overtime, Sunday or holiday hours (%s h) are paid from the employee rate of K %s, which is below the minimum wage. They were not adjusted.',
                number_format($otherHours, 2),
                number_format($employeeRate, 2)
            );
        }

        $calculated = self::calculate($employeeRate, $segmentHours);

        if (!$affected || ($calculated['adjustment'] <= 0 && $reasons === [])) {
            $status = self::STATUS_UNCHANGED;
            $reasons = [];
        } else {
            $status = $reasons === [] ? self::STATUS_ADJUSTED : self::STATUS_REVIEW;
        }

        return $this->result($status, $reasons, $employeeRate, $regularHours, $calculated['segments'], $segments, $calculated['adjustment']);
    }

    // ============ PURE CALCULATION (unit tested) ============

    /**
     * Split a pay period into segments with one minimum rate each.
     *
     * @param  array<int, array{effective_from: string, hourly_rate: float}>  $rates  sorted ascending
     * @return array<int, array{start: string, end: string, minimum_rate: float, effective_from: string}>
     */
    public static function segmentsForPeriod(Carbon $start, Carbon $end, array $rates): array
    {
        $start = $start->copy()->startOfDay();
        $end = $end->copy()->startOfDay();
        $segments = [];

        foreach ($rates as $index => $rate) {
            $from = Carbon::parse($rate['effective_from'])->startOfDay();
            $until = isset($rates[$index + 1])
                ? Carbon::parse($rates[$index + 1]['effective_from'])->startOfDay()->subDay()
                : $end->copy();

            $segmentStart = $from->greaterThan($start) ? $from : $start->copy();
            $segmentEnd = $until->lessThan($end) ? $until : $end->copy();

            if ($segmentStart->lessThanOrEqualTo($segmentEnd)) {
                $segments[] = [
                    'start' => $segmentStart->toDateString(),
                    'end' => $segmentEnd->toDateString(),
                    'minimum_rate' => round((float) $rate['hourly_rate'], 2),
                    'effective_from' => $from->toDateString(),
                ];
            }
        }

        return $segments;
    }

    /**
     * Allocate the payroll's regular hours to rate segments by date.
     *
     * Regular hours fill the regular-hour cap in date order; whatever is
     * left over is overtime (as in the attendance summary), so the cap is
     * consumed chronologically.
     *
     * @param  array<string, float>  $pool  date => regular-pool hours worked
     * @return array{segments: array, reconciled: bool}|null  null if hours exist but no dates to place them on
     */
    public static function allocateRegularHours(array $pool, float $regularHours, float $overtimeHours, array $segments): ?array
    {
        ksort($pool);
        $perSegment = array_fill(0, count($segments), 0.0);
        $poolPerSegment = array_fill(0, count($segments), 0.0);
        $remaining = $regularHours;

        foreach ($pool as $date => $dayHours) {
            $index = self::segmentIndexFor($date, $segments);
            if ($index === null) {
                continue;
            }
            $poolPerSegment[$index] += $dayHours;
            $take = min($dayHours, max(0, $remaining));
            $perSegment[$index] += $take;
            $remaining -= $take;
        }

        $poolTotal = array_sum($poolPerSegment);
        $reconciled = abs($poolTotal - ($regularHours + $overtimeHours)) <= self::EPSILON;

        if ($remaining > self::EPSILON) {
            // Summary has more regular hours than the logs (manual override).
            if ($poolTotal <= 0) {
                return $regularHours > 0 ? null : ['segments' => self::emptySegments($segments), 'reconciled' => true];
            }
            foreach ($poolPerSegment as $index => $segmentPool) {
                $perSegment[$index] += $remaining * ($segmentPool / $poolTotal);
            }
            $reconciled = false;
        }

        $result = [];
        foreach ($segments as $index => $segment) {
            $result[] = $segment + ['hours' => round($perSegment[$index], 2)];
        }

        return ['segments' => $result, 'reconciled' => $reconciled];
    }

    /**
     * Top each segment's regular hours up to its minimum rate.
     *
     * @param  array<int, array{hours: float, minimum_rate: float}>  $segments
     * @return array{segments: array, adjustment: float}
     */
    public static function calculate(float $employeeRate, array $segments): array
    {
        $total = 0.0;
        foreach ($segments as $i => $segment) {
            $hours = (float) $segment['hours'];
            $minimum = (float) $segment['minimum_rate'];
            $applicable = max($employeeRate, $minimum);
            $adjustment = $employeeRate < $minimum ? round($hours * ($minimum - $employeeRate), 2) : 0.0;

            $segments[$i]['employee_rate'] = round($employeeRate, 4);
            $segments[$i]['applicable_rate'] = round($applicable, 4);
            $segments[$i]['earnings'] = round($hours * $applicable, 2);
            $segments[$i]['adjustment'] = $adjustment;
            $total += $adjustment;
        }

        return ['segments' => $segments, 'adjustment' => round($total, 2)];
    }

    // ============ HELPERS ============

    /** @return array<int, array{effective_from: string, hourly_rate: float}> */
    private function rates(): array
    {
        return MinimumWageRate::orderBy('effective_from')->get()
            ->map(fn (MinimumWageRate $rate) => [
                'effective_from' => $rate->effective_from->toDateString(),
                'hourly_rate' => (float) $rate->hourly_rate,
            ])->all();
    }

    private static function segmentIndexFor(string $date, array $segments): ?int
    {
        foreach ($segments as $index => $segment) {
            if ($date >= $segment['start'] && $date <= $segment['end']) {
                return $index;
            }
        }

        return null;
    }

    private static function emptySegments(array $segments): array
    {
        return array_map(fn ($segment) => $segment + ['hours' => 0.0], $segments);
    }

    private function result(string $status, array $reasons, float $employeeRate, float $regularHours, array $segments, array $periodSegments, float $adjustment = 0.0): array
    {
        if (!isset($segments[0]['earnings'])) {
            $segments = self::calculate($employeeRate, $segments)['segments'];
        }

        $adjusting = array_filter($segments, fn ($segment) => ($segment['adjustment'] ?? 0) > 0);
        $last = end($periodSegments);

        return [
            'status' => $status,
            'reasons' => $reasons,
            'employee_rate' => round($employeeRate, 4),
            'minimum_rate' => $last['minimum_rate'],
            'regular_hours' => round($regularHours, 2),
            'segments' => array_values($segments),
            'adjustment' => round($adjustment, 2),
            'effective_date' => $adjusting ? end($adjusting)['effective_from'] : $last['effective_from'],
            'assessed_at' => now()->toDateTimeString(),
        ];
    }
}
