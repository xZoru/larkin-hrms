<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $companyIds = $user->isSuperAdmin()
            ? Company::query()->pluck('id')
            : $user->companies()->pluck('companies.id');
        if ($companyIds->isEmpty() && $user->company_id) {
            $companyIds = collect([$user->company_id]);
        }
        $dashboardCompanyLabel = $user->isSuperAdmin()
            ? 'All Companies'
            : ($companyIds->count() > 1
                ? 'All Accessible Companies'
                : ($user->getCurrentCompanyName() ?? 'Company'));
        $allowedTypes = $user->getAllowedEmployeeTypes();
        $today = Carbon::today();

        $scopedEmployees = fn ($query) => $query->whereIn('company_id', $companyIds)
            ->active()
            ->whereIn('employee_type', $allowedTypes);

        // ---- Leave ----
        $pendingLeaveQuery = LeaveRequest::whereHas('employee', $scopedEmployees)->where('status', 'Pending');
        $pendingLeaveCount = (clone $pendingLeaveQuery)->count();
        $recentLeaveRequests = $pendingLeaveQuery->with('employee.company')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $expatriatesOnLeave = LeaveRequest::with('employee.company')
            ->where('status', 'Approved')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->whereHas('employee', fn ($query) => $query->whereIn('company_id', $companyIds)
                ->active()
                ->where('employee_type', 'Expatriate'))
            ->orderBy('end_date')
            ->limit(10)
            ->get();

        // ---- Expatriate documents & birthdays ----
        $expatriates = Employee::with('company')
            ->whereIn('company_id', $companyIds)
            ->where('employee_type', 'Expatriate')
            ->active()
            ->get();

        $expiringDocs = collect();
        foreach ($expatriates as $employee) {
            foreach (['Visa' => 'visa_expiry', 'Passport' => 'passport_expiry'] as $label => $field) {
                if (!$employee->$field) {
                    continue;
                }
                $expiry = Carbon::parse($employee->$field)->startOfDay();
                $days = (int) $today->diffInDays($expiry, false);
                if ($days >= 0 && $days < 60) {
                    $expiringDocs->push((object) [
                        'employee' => $employee,
                        'document' => $label,
                        'expiry_date' => $expiry,
                        'days' => $days,
                    ]);
                }
            }
        }
        $expiringDocs = $expiringDocs->sortBy('days')->values();

        $birthdays = $expatriates->filter(fn ($e) => $e->date_of_birth)->map(function ($e) use ($today) {
            $next = $e->date_of_birth->copy()->year($today->year);
            if ($next->lt($today)) {
                $next->addYear();
            }
            $e->next_birthday = $next;
            $e->birthday_days = (int) $today->diffInDays($next, false);

            return $e;
        })->sortBy('birthday_days');
        $todaysBirthdays = $birthdays->where('birthday_days', 0);
        $upcomingBirthdays = $birthdays->where('birthday_days', '>', 0)
            ->take(8)
            ->groupBy(fn ($e) => $e->next_birthday->toDateString());

        return view('dashboard', compact(
            'recentLeaveRequests',
            'expatriatesOnLeave',
            'dashboardCompanyLabel',
            'expiringDocs',
            'todaysBirthdays',
            'upcomingBirthdays',
            'pendingLeaveCount'
        ));
    }
}
