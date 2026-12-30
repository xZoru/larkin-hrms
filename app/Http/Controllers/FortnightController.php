<?php

namespace App\Http\Controllers;

use App\Models\Fortnight;
use App\Services\FortnightService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FortnightController extends Controller
{
    public function index(Request $request)
    {
        $years = Fortnight::select('year')->distinct()->orderByDesc('year')->pluck('year');
        $currentFortnight = FortnightService::current();
        $currentYear = 2000 + (int) substr($currentFortnight, 0, 2);

        $year = (int) $request->input('year', $years->contains($currentYear) ? $currentYear : ($years->first() ?? $currentYear));
        $fortnights = Fortnight::forYear($year)->orderBy('sequence')->get();
        $used = FortnightService::usedNumbers($fortnights->pluck('fortnight_number'))->flip();

        // Generator form defaults: the year after the latest generated one,
        // starting the day after it ends. Validation errors keep the old input.
        $genYear = (int) old('year', $years->isNotEmpty() ? $years->max() + 1 : $currentYear);
        $genStart = old('start_date')
            ? Carbon::parse(old('start_date'))
            : FortnightService::suggestedStart($genYear);
        $genCount = (int) old('count', FortnightService::suggestedCount($genYear, $genStart));
        $genExisting = Fortnight::forYear($genYear)->count();

        return view('management.fortnights.index', compact(
            'years', 'year', 'fortnights', 'used', 'currentFortnight',
            'genYear', 'genStart', 'genCount', 'genExisting'
        ));
    }

    /** AJAX helper so the form can refresh its defaults when the year changes. */
    public function suggest(Request $request)
    {
        $request->validate(['year' => 'required|integer|min:2000|max:2099']);
        $year = (int) $request->year;
        $start = FortnightService::suggestedStart($year);

        return response()->json([
            'start_date' => $start->toDateString(),
            'count' => FortnightService::suggestedCount($year, $start),
            'existing' => Fortnight::forYear($year)->count(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'year' => 'required|integer|min:2000|max:2099',
            'start_date' => 'required|date',
            'count' => 'required|integer|min:1|max:27',
        ]);

        $year = (int) $data['year'];
        $rows = FortnightService::generate($year, Carbon::parse($data['start_date']), (int) $data['count'], auth()->id());

        return redirect()->route('fortnights.index', ['year' => $year])->with('success', sprintf(
            'Generated %d fortnights for %d: FN%s (%s) to FN%s (%s).',
            $rows->count(),
            $year,
            $rows->first()['fortnight_number'],
            $rows->first()['start_date']->format('d/m/Y'),
            $rows->last()['fortnight_number'],
            $rows->last()['end_date']->format('d/m/Y')
        ));
    }

    public function destroyYear(int $year)
    {
        $deleted = FortnightService::deleteYear($year);

        return redirect()->route('fortnights.index')
            ->with('success', "Deleted {$deleted} fortnights for {$year}.");
    }
}
