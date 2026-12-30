<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fortnights', function (Blueprint $table) {
            $table->id();
            // YYNN, e.g. 2601 = first fortnight of the 2026 pay year.
            $table->string('fortnight_number', 10)->unique();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('sequence');
            $table->date('start_date');
            $table->date('end_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['start_date', 'end_date']);
            $table->index('year');
        });

        // Back-fill every pay year already referenced by payroll or attendance
        // data (plus the current one) using the formula the system used until
        // now: FN01 starts 25 Dec of the previous year, 14 days per fortnight.
        // This keeps every existing record's period exactly as it was.
        $years = collect(['payrolls', 'attendance_logs', 'attendance_summaries'])
            ->filter(fn ($table) => Schema::hasTable($table))
            ->flatMap(fn ($table) => DB::table($table)->distinct()->pluck('fortnight_number'))
            ->map(fn ($fn) => (int) substr((string) $fn, 0, 2))
            ->push((int) now()->format('y'))
            ->filter(fn ($yy) => $yy > 0)
            ->unique();

        $now = now();
        $rows = [];
        foreach ($years as $yy) {
            $anchor = Carbon::create(2000 + $yy - 1, 12, 25)->startOfDay();
            for ($i = 1; $i <= 26; $i++) {
                $start = $anchor->copy()->addDays(($i - 1) * 14);
                $rows[] = [
                    'fortnight_number' => sprintf('%02d%02d', $yy, $i),
                    'year' => 2000 + $yy,
                    'sequence' => $i,
                    'start_date' => $start->toDateString(),
                    'end_date' => $start->copy()->addDays(13)->toDateString(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows) {
            DB::table('fortnights')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fortnights');
    }
};
