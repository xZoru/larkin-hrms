<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Effective-dated national minimum wage. A rate applies from its
        // effective_from date until the day before the next rate starts.
        Schema::create('minimum_wage_rates', function (Blueprint $table) {
            $table->id();
            $table->date('effective_from')->unique();
            $table->decimal('hourly_rate', 8, 2);
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();
        DB::table('minimum_wage_rates')->insert([
            [
                // Start date of the previous rate is not recorded; it applies
                // to every date before the 2027 determination.
                'effective_from' => '2000-01-01',
                'hourly_rate' => 5.00,
                'notes' => 'Previous PNG national minimum wage (applies before 1 Jan 2027)',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'effective_from' => '2027-01-01',
                'hourly_rate' => 5.25,
                'notes' => 'PNG national minimum wage effective 1 January 2027',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('minimum_wage_rates');
    }
};
