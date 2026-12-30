<?php

namespace Tests\Unit;

use App\Services\MinimumWageService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class MinimumWageServiceTest extends TestCase
{
    private const RATES = [
        ['effective_from' => '2000-01-01', 'hourly_rate' => 5.00],
        ['effective_from' => '2027-01-01', 'hourly_rate' => 5.25],
    ];

    /** FN2701: 24 Dec 2026 – 6 Jan 2027. */
    private function fn2701Segments(): array
    {
        return MinimumWageService::segmentsForPeriod(Carbon::parse('2026-12-24'), Carbon::parse('2027-01-06'), self::RATES);
    }

    /** 8 hours every weekday-ish day of FN2701 (Sundays excluded by the caller). */
    private function pool(array $dates, float $hours = 8): array
    {
        return array_fill_keys($dates, $hours);
    }

    public function test_first_fortnight_of_2027_splits_at_the_effective_date(): void
    {
        $segments = $this->fn2701Segments();

        $this->assertCount(2, $segments);
        $this->assertSame(['2026-12-24', '2026-12-31', 5.0], [$segments[0]['start'], $segments[0]['end'], $segments[0]['minimum_rate']]);
        $this->assertSame(['2027-01-01', '2027-01-06', 5.25], [$segments[1]['start'], $segments[1]['end'], $segments[1]['minimum_rate']]);
        $this->assertSame('2027-01-01', $segments[1]['effective_from']);
    }

    public function test_later_fortnight_has_a_single_segment(): void
    {
        $segments = MinimumWageService::segmentsForPeriod(Carbon::parse('2027-01-07'), Carbon::parse('2027-01-20'), self::RATES);

        $this->assertCount(1, $segments);
        $this->assertSame(5.25, $segments[0]['minimum_rate']);
    }

    public function test_future_rate_is_picked_up_from_configuration_only(): void
    {
        $rates = array_merge(self::RATES, [['effective_from' => '2028-01-01', 'hourly_rate' => 5.60]]);
        $segments = MinimumWageService::segmentsForPeriod(Carbon::parse('2027-12-23'), Carbon::parse('2028-01-05'), $rates);

        $this->assertSame([5.25, 5.6], array_column($segments, 'minimum_rate'));
        $this->assertSame('2027-12-31', $segments[0]['end']);
    }

    public function test_hours_are_allocated_by_date(): void
    {
        // 5 Dec days (40h) + 5 Jan days (40h) = 80h, all regular.
        $pool = $this->pool(['2026-12-24', '2026-12-28', '2026-12-29', '2026-12-30', '2026-12-31',
            '2027-01-01', '2027-01-02', '2027-01-04', '2027-01-05', '2027-01-06']);
        $result = MinimumWageService::allocateRegularHours($pool, 80, 0, $this->fn2701Segments());

        $this->assertTrue($result['reconciled']);
        $this->assertSame([40.0, 40.0], array_column($result['segments'], 'hours'));
    }

    public function test_regular_cap_is_used_chronologically_and_overtime_falls_on_later_days(): void
    {
        // 96h worked, cap 84 → 12h overtime, taken from the last (January) days.
        $pool = $this->pool(['2026-12-24', '2026-12-26', '2026-12-28', '2026-12-29', '2026-12-30', '2026-12-31',
            '2027-01-01', '2027-01-02', '2027-01-04', '2027-01-05', '2027-01-06', '2027-01-03']);
        $result = MinimumWageService::allocateRegularHours($pool, 84, 12, $this->fn2701Segments());

        $this->assertTrue($result['reconciled']);
        $this->assertSame([48.0, 36.0], array_column($result['segments'], 'hours'));
    }

    public function test_manual_override_is_split_proportionally_and_flagged(): void
    {
        $pool = $this->pool(['2026-12-24', '2027-01-04'], 8); // 16h logged
        $result = MinimumWageService::allocateRegularHours($pool, 20, 0, $this->fn2701Segments());

        $this->assertFalse($result['reconciled']);
        $this->assertSame([10.0, 10.0], array_column($result['segments'], 'hours'));
    }

    public function test_no_logs_cannot_be_allocated(): void
    {
        $this->assertNull(MinimumWageService::allocateRegularHours([], 80, 0, $this->fn2701Segments()));
    }

    public function test_employee_at_old_minimum_is_topped_up_for_january_only(): void
    {
        $segments = $this->withHours($this->fn2701Segments(), [40, 36]);
        $result = MinimumWageService::calculate(5.00, $segments);

        $this->assertSame(0.0, $result['segments'][0]['adjustment']);  // December stays at K5.00
        $this->assertSame(200.0, $result['segments'][0]['earnings']);
        $this->assertSame(9.0, $result['segments'][1]['adjustment']);  // 36h × K0.25
        $this->assertSame(189.0, $result['segments'][1]['earnings']);  // 36h × K5.25
        $this->assertSame(9.0, $result['adjustment']);
    }

    public function test_employee_below_both_minimums_is_topped_up_per_period(): void
    {
        $result = MinimumWageService::calculate(4.80, $this->withHours($this->fn2701Segments(), [40, 36]));

        $this->assertSame(8.0, $result['segments'][0]['adjustment']);   // 40 × 0.20
        $this->assertSame(16.2, $result['segments'][1]['adjustment']);  // 36 × 0.45
        $this->assertSame(24.2, $result['adjustment']);
    }

    public function test_employee_at_or_above_new_minimum_is_unchanged(): void
    {
        foreach ([5.25, 5.26, 12.50] as $rate) {
            $result = MinimumWageService::calculate($rate, $this->withHours($this->fn2701Segments(), [40, 36]));
            $this->assertSame(0.0, $result['adjustment'], "rate {$rate}");
            $this->assertSame(round(76 * $rate, 2), round($result['segments'][0]['earnings'] + $result['segments'][1]['earnings'], 2));
        }
    }

    public function test_adjustment_is_not_a_flat_increase(): void
    {
        // K5.10 needs K0.15/h in January, not K0.25/h.
        $result = MinimumWageService::calculate(5.10, $this->withHours($this->fn2701Segments(), [0, 84]));
        $this->assertSame(12.6, $result['adjustment']);
    }

    private function withHours(array $segments, array $hours): array
    {
        foreach ($segments as $i => $segment) {
            $segments[$i]['hours'] = (float) $hours[$i];
        }

        return $segments;
    }
}
