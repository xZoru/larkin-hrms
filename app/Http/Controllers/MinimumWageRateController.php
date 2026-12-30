<?php

namespace App\Http\Controllers;

use App\Models\MinimumWageRate;
use App\Models\Payroll;
use Illuminate\Http\Request;

/**
 * Management > Minimum Wage: effective-dated national minimum hourly rates.
 * Payroll reads these through MinimumWageService, so a future change is a
 * new row here, not a code change.
 */
class MinimumWageRateController extends Controller
{
    public function index()
    {
        $rates = MinimumWageRate::with('createdBy')->orderByDesc('effective_from')->get();
        $lockedUntil = $this->lockedUntil();

        return view('management.minimum-wage.index', compact('rates', 'lockedUntil'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'effective_from' => 'required|date|unique:minimum_wage_rates,effective_from',
            'hourly_rate' => 'required|numeric|min:0.01|max:9999',
            'notes' => 'nullable|string|max:255',
        ]);

        $lockedUntil = $this->lockedUntil();
        if ($lockedUntil && $data['effective_from'] <= $lockedUntil) {
            return back()->withInput()->withErrors([
                'effective_from' => 'The effective date must be after ' . \Carbon\Carbon::parse($lockedUntil)->format('d/m/Y') . ', the end of the latest approved payroll.',
            ]);
        }

        MinimumWageRate::create($data + ['created_by' => auth()->id()]);

        return redirect()->route('minimum-wage.index')->with('success', 'Minimum wage rate added.');
    }

    public function destroy(MinimumWageRate $minimumWageRate)
    {
        $lockedUntil = $this->lockedUntil();
        if ($lockedUntil && $minimumWageRate->effective_from->toDateString() <= $lockedUntil) {
            return back()->withErrors(['rate' => 'This rate applies to an approved payroll period and cannot be deleted.']);
        }

        $minimumWageRate->delete();

        return redirect()->route('minimum-wage.index')->with('success', 'Minimum wage rate deleted.');
    }

    /**
     * Last date covered by an approved/paid/locked payroll. Rates in force on
     * or before it are locked so finalized periods keep their history.
     */
    private function lockedUntil(): ?string
    {
        $end = Payroll::whereIn('status', ['Approved', 'Paid', 'Locked'])->max('period_end');

        return $end ? \Carbon\Carbon::parse($end)->toDateString() : null;
    }
}
