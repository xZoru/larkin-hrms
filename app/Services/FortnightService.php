<?php

namespace App\Services;

use App\Models\Fortnight;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Single source of truth for fortnight numbers and their pay periods.
 *
 * Fortnight numbers are "YYNN": YY = pay year, NN = sequence within that year
 * (2601 = first fortnight of 2026). Periods come from the `fortnights` table,
 * filled in via Management > Fortnights. If a number has not been generated
 * yet, the legacy formula (FN01 starts 25 Dec of the previous year, 14 days
 * each) is used so nothing breaks.
 */
class FortnightService
{
    /** Tables that store a fortnight_number; a fortnight used here is locked. */
    public const USAGE_TABLES = ['payrolls', 'attendance_logs', 'attendance_summaries'];

    /** @var array<string, array{start: Carbon, end: Carbon}|null> */
    private static array $periodCache = [];

    /**
     * Start and end of a fortnight. Start is 00:00:00 of day 1, end is
     * 23:59:59 of day 14, so holidays/logs on either boundary are included.
     *
     * @return array{start: Carbon, end: Carbon}
     */
    public static function period(string $fortnight): array
    {
        $fortnight = trim($fortnight);

        if (!array_key_exists($fortnight, self::$periodCache)) {
            $row = Fortnight::where('fortnight_number', $fortnight)->first();
            self::$periodCache[$fortnight] = $row
                ? ['start' => $row->start_date->copy()->startOfDay(), 'end' => $row->end_date->copy()->endOfDay()]
                : null;
        }

        $period = self::$periodCache[$fortnight] ?? self::legacyPeriod($fortnight);

        // Return copies so callers mutating the Carbon objects can't poison the cache.
        return ['start' => $period['start']->copy(), 'end' => $period['end']->copy()];
    }

    /** Fortnight number that contains the given date. */
    public static function forDate($date): string
    {
        $date = Carbon::parse($date)->startOfDay();

        $fn = Fortnight::containing($date)->value('fortnight_number');

        return $fn ?: self::legacyForDate($date);
    }

    public static function current(): string
    {
        return self::forDate(now());
    }

    /**
     * Fortnight numbers to offer in dropdowns: the current pay year and any
     * later year already generated. Older years drop out once a newer year
     * has been generated and started. $include keeps a specific fortnight
     * (e.g. one selected via ?fortnight=) in the list even if it is older.
     *
     * @return string[]
     */
    public static function selectable(?string $include = null): array
    {
        $current = self::current();
        $currentYear = 2000 + (int) substr($current, 0, 2);

        $query = Fortnight::where('year', '>=', $currentYear);
        if ($include) {
            $query->orWhere('fortnight_number', $include);
        }
        $fortnights = $query->orderBy('start_date')->pluck('fortnight_number')->all();

        if (empty($fortnights)) {
            // Current year not generated yet: fall back to the legacy numbering.
            $yy = substr($current, 0, 2);
            $fortnights = array_map(fn ($i) => $yy . str_pad($i, 2, '0', STR_PAD_LEFT), range(1, 26));
        }

        if ($include && !in_array($include, $fortnights, true)) {
            array_unshift($fortnights, $include);
        }

        return $fortnights;
    }

    /** @return array<string, array{start: Carbon, end: Carbon}> */
    public static function periodsFor(iterable $fortnights): array
    {
        $periods = [];
        foreach ($fortnights as $fn) {
            $periods[$fn] = self::period((string) $fn);
        }

        return $periods;
    }

    // ============ GENERATOR ============

    /**
     * Suggested first day of FN01 for a pay year: the day after the previous
     * year's last fortnight, so cycles stay continuous year to year.
     */
    public static function suggestedStart(int $year): Carbon
    {
        $previous = Fortnight::where('year', '<', $year)->orderByDesc('end_date')->first();
        if ($previous) {
            return $previous->end_date->copy()->addDay();
        }

        $next = Fortnight::where('year', '>', $year)->orderBy('start_date')->first();
        if ($next) {
            return $next->start_date->copy()->subDays(26 * 14);
        }

        return Carbon::create($year - 1, 12, 25)->startOfDay();
    }

    /** Suggested number of fortnights so the year ends where the next begins. */
    public static function suggestedCount(int $year, Carbon $start): int
    {
        // 26 fortnights = 364 days, so the cycle drifts 1-2 days earlier each
        // year and roughly every 11 years a 27th fortnight is needed. Pick
        // whichever count lands the next year's FN01 closest to 25 Dec.
        $target = Carbon::create($year, 12, 25);
        $driftWith26 = abs($start->copy()->addDays(26 * 14)->diffInDays($target, false));
        $driftWith27 = abs($start->copy()->addDays(27 * 14)->diffInDays($target, false));

        return $driftWith27 < $driftWith26 ? 27 : 26;
    }

    /** @return Collection<int, array{fortnight_number: string, year: int, sequence: int, start_date: Carbon, end_date: Carbon}> */
    public static function build(int $year, Carbon $start, int $count): Collection
    {
        $yy = str_pad((string) ($year % 100), 2, '0', STR_PAD_LEFT);
        $start = $start->copy()->startOfDay();

        return collect(range(1, $count))->map(function ($i) use ($yy, $year, $start) {
            $fnStart = $start->copy()->addDays(($i - 1) * 14);

            return [
                'fortnight_number' => $yy . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'year' => $year,
                'sequence' => $i,
                'start_date' => $fnStart,
                'end_date' => $fnStart->copy()->addDays(13),
            ];
        });
    }

    /**
     * Problems that would stop generation; empty means it's safe.
     *
     * @return string[]
     */
    public static function validateGeneration(int $year, Carbon $start, int $count): array
    {
        $rows = self::build($year, $start, $count);
        $first = $rows->first()['start_date'];
        $last = $rows->last()['end_date'];
        $errors = [];

        $overlap = Fortnight::where('year', '!=', $year)
            ->whereDate('start_date', '<=', $last->toDateString())
            ->whereDate('end_date', '>=', $first->toDateString())
            ->orderBy('start_date')
            ->get();

        if ($overlap->isNotEmpty()) {
            $errors[] = sprintf(
                'These dates overlap existing fortnights %s (%s - %s).',
                $overlap->pluck('fortnight_number')->implode(', '),
                $overlap->first()->start_date->format('d/m/Y'),
                $overlap->last()->end_date->format('d/m/Y')
            );
        }

        // Fortnights already used by payroll/attendance must keep their dates,
        // and must not disappear when the count shrinks.
        $existing = Fortnight::forYear($year)->get()->keyBy('fortnight_number');
        $planned = $rows->keyBy('fortnight_number');
        $changed = $existing->filter(function (Fortnight $fn, string $number) use ($planned) {
            $new = $planned->get($number);

            return !$new
                || !$fn->start_date->isSameDay($new['start_date'])
                || !$fn->end_date->isSameDay($new['end_date']);
        })->keys();

        $locked = self::usedNumbers($changed);
        if ($locked->isNotEmpty()) {
            $errors[] = sprintf(
                'Fortnights %s already have payroll or attendance records, so their dates cannot be changed or removed.',
                $locked->implode(', ')
            );
        }

        return $errors;
    }

    /** Create or replace a pay year's fortnights. */
    public static function generate(int $year, Carbon $start, int $count, ?int $userId = null): Collection
    {
        $errors = self::validateGeneration($year, $start, $count);
        if ($errors) {
            throw ValidationException::withMessages(['start_date' => $errors]);
        }

        $rows = self::build($year, $start, $count);

        DB::transaction(function () use ($year, $rows, $userId) {
            Fortnight::forYear($year)
                ->whereNotIn('fortnight_number', $rows->pluck('fortnight_number'))
                ->delete();

            foreach ($rows as $row) {
                Fortnight::updateOrCreate(
                    ['fortnight_number' => $row['fortnight_number']],
                    [
                        'year' => $row['year'],
                        'sequence' => $row['sequence'],
                        'start_date' => $row['start_date']->toDateString(),
                        'end_date' => $row['end_date']->toDateString(),
                        'created_by' => $userId,
                    ]
                );
            }
        });

        self::flushCache();

        return $rows;
    }

    /** Delete a pay year's fortnights, refusing if any of them is in use. */
    public static function deleteYear(int $year): int
    {
        $numbers = Fortnight::forYear($year)->pluck('fortnight_number');
        $locked = self::usedNumbers($numbers);

        if ($locked->isNotEmpty()) {
            throw ValidationException::withMessages([
                'year' => "Cannot delete {$year}: fortnights {$locked->implode(', ')} have payroll or attendance records.",
            ]);
        }

        $deleted = Fortnight::forYear($year)->delete();
        self::flushCache();

        return $deleted;
    }

    /**
     * Which of the given fortnight numbers have payroll or attendance records.
     *
     * @return Collection<int, string>
     */
    public static function usedNumbers(iterable $numbers): Collection
    {
        $numbers = collect($numbers)->map(fn ($n) => (string) $n)->values();
        if ($numbers->isEmpty()) {
            return collect();
        }

        return collect(self::USAGE_TABLES)
            ->flatMap(fn ($table) => DB::table($table)->whereIn('fortnight_number', $numbers)->distinct()->pluck('fortnight_number'))
            ->map(fn ($n) => (string) $n)
            ->unique()
            ->sort()
            ->values();
    }

    public static function flushCache(): void
    {
        self::$periodCache = [];
    }

    // ============ LEGACY FALLBACK ============

    /** The original formula: FN01 starts 25 Dec of the previous year. */
    public static function legacyPeriod(string $fortnight): array
    {
        $yy = (int) substr($fortnight, 0, 2);
        $sequence = max(1, (int) substr($fortnight, 2));
        $start = Carbon::create(2000 + $yy - 1, 12, 25)->startOfDay()->addDays(($sequence - 1) * 14);

        return ['start' => $start, 'end' => $start->copy()->addDays(13)->endOfDay()];
    }

    public static function legacyForDate(Carbon $date): string
    {
        // Dates from 25 Dec onwards belong to the next pay year.
        $year = $date->month === 12 && $date->day >= 25 ? $date->year + 1 : $date->year;
        $anchor = Carbon::create($year - 1, 12, 25)->startOfDay();
        $sequence = min(26, intdiv((int) $anchor->diffInDays($date), 14) + 1);

        return str_pad((string) ($year % 100), 2, '0', STR_PAD_LEFT) . str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
    }
}
