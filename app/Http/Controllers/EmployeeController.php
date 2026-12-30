<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Company;
use App\Models\Department;
use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\EmployeeAssignment;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    /**
     * Helper method to get company ID from session or default
     */
    private function getCompanyId()
    {
        return auth()->user()->getCurrentCompanyId();
    }

    private function getPositionSuggestions($companyId = null)
    {
        return Employee::query()->active()
            ->when($companyId, function ($query) use ($companyId) {
                $query->where('company_id', $companyId);
            })
            ->whereNotNull('position')
            ->where('position', '!=', '')
            ->distinct()
            ->orderBy('position')
            ->pluck('position');
    }

    // Display a listing of employees
    public function index(Request $request)
    {
        $user = auth()->user();
        $companyId = $this->getCompanyId();
        $allowedTypes = $user->getAllowedEmployeeTypes();

        $query = Employee::with(['company', 'department', 'assignments.branch']);

        $query->where('company_id', $companyId);

        $query->whereIn('employee_type', $allowedTypes)
            ->when($request->search, function($query) use ($request) {
                return $query->where(function($q) use ($request) {
                    $q->where('full_name', 'like', '%' . $request->search . '%')
                      ->orWhere('employee_number', 'like', '%' . $request->search . '%');
                });
            })
            ->when($request->position, function($query) use ($request) {
                return $query->where('position', $request->position);
            })
            ->when($request->department, function($query) use ($request) {
                return $query->where('department_id', $request->department);
            })
            ->when($request->branch_id === 'unassigned', function ($query) {
                $today = now()->toDateString();
                return $query->whereDoesntHave('assignments', function ($assignment) use ($today) {
                    $assignment->whereDate('from_date', '<=', $today)
                        ->where(function ($dates) use ($today) {
                            $dates->whereNull('to_date')->orWhereDate('to_date', '>=', $today);
                        });
                });
            })
            ->when($request->branch_id && $request->branch_id !== 'unassigned', function($query) use ($request) {
                return $query->atBranch($request->branch_id);
            })
            ->when($request->employee_type, function($query) use ($request) {
                return $query->where('employee_type', $request->employee_type);
            })
            ->when($request->status, function($query) use ($request) {
                return $query->where('status', $request->status);
            });

        $employees = $query
            ->orderBy('employee_number')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20);

        $positions = $this->getPositionSuggestions($companyId);
        $departments = Department::where('company_id', $companyId)
            ->orderBy('name')
            ->get();

        $branches = Branch::where('company_id', $companyId)->where('is_active', true)->orderBy('name')->get();
        return view('employees.index', compact('employees', 'positions', 'departments', 'branches'));
    }

    // Show the form for creating a new employee
    public function create()
    {
        $user = auth()->user();
        $companyId = $this->getCompanyId(); 
        
        if ($user->isSuperAdmin()) {
            $companies = Company::where('is_active', true)->get();
        } else {
            $companies = Company::where('id', $companyId)->get();
        }
        
        // Pull ALL departments because they are now universal system-wide!
        $departments = Department::all(); 
        
        $positions = $this->getPositionSuggestions($user->isSuperAdmin() ? null : $companyId);

        $branches = Branch::whereIn('company_id', $companies->pluck('id'))->where('is_active', true)->orderBy('name')->get();
        return view('employees.create', compact('companies', 'departments', 'positions', 'branches'));
    }

    // Store a newly created employee
    public function store(StoreEmployeeRequest $request)
    {
        $data = $request->validated();
        $branchId = $data['branch_id'] ?? null;
        unset($data['branch_id']);

        $data['first_name'] = $request->first_name;
        $data['middle_name'] = $request->middle_name;
        $data['last_name'] = $request->last_name;
        $data['extension_name'] = $request->extension_name;

        $fullName = $request->first_name;
        if ($request->middle_name) {
            $fullName .= ' ' . $request->middle_name;
        }
        $fullName .= ' ' . $request->last_name;
        if ($request->extension_name) {
            $fullName .= ' ' . $request->extension_name;
        }

        $data['full_name'] = $fullName;
        $data['position'] = trim($request->position);
        $data['position_id'] = null;
        $data['workshift'] = $request->input('workshift');
        $data['allowance'] = $request->allowance ?? 0;
        $data['status'] = $request->status ?? 'Active';
        $data['employee_type'] = $request->employee_type ?? 'National';
        $data['marital_status'] = $request->marital_status;
        $data['gender'] = $request->gender;
        $data['joining_date'] = $request->joining_date;
        $data['date_of_birth'] = $request->date_of_birth;
        $data['company_id'] = $request->company_id;
        
        $departmentName = trim($request->department_name);
        if (!empty($departmentName)) {
            $department = Department::firstOrCreate(
                [
                    'name' => $departmentName,
                    'company_id' => $request->company_id,
                ],
                [
                    'code' => strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $departmentName), 0, 3)) . '-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT),
                    'is_active' => true,
                ]
            );
            $data['department_id'] = $department->id;
        }

        if ($request->fortnight_hours === 'custom') {
            $data['fortnight_hours'] = $request->filled('custom_fortnight_hours')
                ? (int) $request->custom_fortnight_hours
                : null;
        } elseif ($request->fortnight_hours === '' || $request->fortnight_hours === null) {
            $data['fortnight_hours'] = null;
        } else {
            $data['fortnight_hours'] = (int) $request->fortnight_hours;
        }

        $selectedCompany = Company::find($request->company_id);
        $fortnightHours = $data['fortnight_hours'] ?? ($selectedCompany->regular_hours ?? 84);
        
        if ($request->filled('monthly_salary') && $request->monthly_salary > 0) {
            $preciseFortnightlyBase = ($request->monthly_salary * 12) / 26;
            $data['base_salary'] = round($preciseFortnightlyBase, 2);
            $data['hourly_rate'] = round($preciseFortnightlyBase / $fortnightHours, 2);
            $data['monthly_salary'] = $request->monthly_salary;
        } 
        else if ($request->filled('hourly_rate') && $request->hourly_rate > 0) {
            $data['hourly_rate'] = $request->hourly_rate;
            $data['base_salary'] = round($request->hourly_rate * $fortnightHours, 2);
            
            $monthlyHours = ($fortnightHours * 26) / 12;
            $data['monthly_salary'] = round($request->hourly_rate * $monthlyHours, 2);
        }

        if (empty($data['employee_number'])) {
            $company = $selectedCompany;
            $lastEmployee = Employee::where('company_id', $data['company_id'])
                ->orderBy('id', 'desc')
                ->first();
            
            if ($lastEmployee) {
                $lastNumber = intval(substr($lastEmployee->employee_number, -4));
                $count = $lastNumber + 1;
            } else {
                $count = 1;
            }
            
            $data['employee_number'] = substr($company->code, 0, 3) . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        }

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('employees/photos', config('filesystems.employee_media_disk'));
        }

        if ($request->input('bank_toggle') !== 'on') {
            $data['payment_method'] = 'Cash';
        }

        $employee = DB::transaction(function () use ($data, $branchId, $request) {
            if ($branchId) {
                abort_unless(Branch::whereKey($branchId)->where('company_id', $data['company_id'])->exists(), 422, 'The selected location does not belong to this company.');
            }
            $employee = Employee::create($data);
            if ($branchId) {
                EmployeeAssignment::create([
                    'employee_id' => $employee->id, 'branch_id' => $branchId,
                    'from_date' => $request->joining_date, 'assigned_by' => auth()->id(),
                ]);
            }
            return $employee;
        });

        if ($request->input('bank_toggle') == 'on') {
            if ($request->has('bank_accounts')) {
                foreach ($request->bank_accounts as $index => $account) {
                    if (!empty($account['account_number'])) {
                        $isPreferred = false;
                        if ($request->input('preferred_account') == $index) {
                            $isPreferred = true;
                        }
                        
                        BankAccount::create([
                            'employee_id' => $employee->id,
                            'account_name' => $account['account_name'],
                            'account_number' => $account['account_number'],
                            'bank_name' => $account['bank_name'],
                            'bsb_code' => $account['bsb_code'],
                            'is_preferred' => $isPreferred,
                            'priority' => $index + 1,
                            'is_active' => true
                        ]);
                    }
                }
            }
        }

        if ($request->input('action') === 'save_new') {
            return redirect()->route('employees.create')
                ->with('success', 'Employee created successfully. Add another?');
        }

        return redirect()->route('employees.index')
            ->with('success', 'Employee created successfully.');
    }

    // Display the specified employee
    public function show(Employee $employee)
    {
        $user = auth()->user();

        if (!$user->isSuperAdmin()) {
            if (!$user->canViewEmployee($employee)) {
                abort(403, 'You are not authorized to view this employee.');
            }
        }

        $employee->load(['company', 'department', 'position', 'bankAccounts', 'documents', 'assignments.branch']);

        $pastEarnings = $employee->payrollItems()
            ->with('payroll')
            ->whereHas('payroll', function ($query) {
                $query->whereIn('status', ['Approved', 'Paid', 'Locked']);
            })
            ->get()
            ->sortByDesc(fn ($item) => $item->payroll->period_end)
            ->values();

        $expiringDocs = [];
        if ($employee->employee_type === 'Expatriate') {
            if ($employee->passport_expiry && $employee->passport_expiry <= now()->addDays(90)) {
                $expiringDocs['passport'] = $employee->passport_expiry;
            }
            if ($employee->visa_expiry && $employee->visa_expiry <= now()->addDays(90)) {
                $expiringDocs['visa'] = $employee->visa_expiry;
            }
            if ($employee->work_permit_expiry && $employee->work_permit_expiry <= now()->addDays(90)) {
                $expiringDocs['work_permit'] = $employee->work_permit_expiry;
            }
        }

        return view('employees.show', compact('employee', 'expiringDocs', 'pastEarnings'));
    }

    public function updateNotes(Request $request, Employee $employee)
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || $user->canViewEmployee($employee), 403, 'You are not authorized to update notes for this employee.');

        $validated = $request->validate([
            'internal_notes' => ['nullable', 'string', 'max:10000'],
            'remove_notes' => ['sometimes', 'boolean'],
        ]);

        $employee->update([
            'internal_notes' => $request->boolean('remove_notes')
                ? null
                : ($validated['internal_notes'] ?? null),
        ]);

        return redirect()->route('employees.show', $employee)->with(
            'success',
            $request->boolean('remove_notes') ? 'Employee notes removed.' : 'Employee notes saved.'
        );
    }

    public function createAssignment(Employee $employee)
    {
        abort_unless($employee->company_id === $this->getCompanyId() || auth()->user()->isSuperAdmin(), 403);
        $branches = Branch::where('company_id', $employee->company_id)->where('is_active', true)->orderBy('name')->get();
        return view('employees.assignment', compact('employee', 'branches'));
    }

    public function storeAssignment(Request $request, Employee $employee)
    {
        abort_unless($employee->company_id === $this->getCompanyId() || auth()->user()->isSuperAdmin(), 403);
        $data = $request->validate([
            'branch_id' => 'required|exists:branches,id', 'from_date' => 'required|date',
            'to_date' => 'nullable|date|after_or_equal:from_date|required_if:is_temporary,1', 'is_temporary' => 'boolean', 'notes' => 'nullable|string|max:255',
        ]);
        abort_unless(Branch::whereKey($data['branch_id'])->where('company_id', $employee->company_id)->exists(), 422);
        DB::transaction(function () use ($data, $employee, $request) {
            // A new ongoing assignment supersedes any prior ongoing assignment from its start date.
            if (empty($data['to_date'])) {
                $employee->assignments()->whereNull('to_date')->whereDate('from_date', '<=', $data['from_date'])
                    ->update(['to_date' => \Carbon\Carbon::parse($data['from_date'])->subDay()->toDateString()]);
            }
            EmployeeAssignment::create($data + ['employee_id' => $employee->id, 'assigned_by' => auth()->id(), 'is_temporary' => $request->boolean('is_temporary')]);
        });
        return redirect()->route('employees.show', $employee)->with('success', 'Employee assignment recorded successfully.');
    }

    public function destroyAssignment(Employee $employee, EmployeeAssignment $assignment)
    {
        abort_unless($assignment->employee_id === $employee->id, 404);
        abort_unless($employee->company_id === $this->getCompanyId() || auth()->user()->isSuperAdmin(), 403);

        $assignment->delete();

        return redirect()->route('employees.show', $employee)
            ->with('success', 'Employee assignment removed successfully.');
    }

    // Show the form for editing the specified employee
    public function edit(Employee $employee)
    {
        $user = auth()->user();
        
        if (!$user->isSuperAdmin()) {
            if (!$user->canViewEmployee($employee)) {
                abort(403, 'You are not authorized to edit this employee.');
            }
        }
        
        $companyId = $this->getCompanyId();
        
        if ($user->isSuperAdmin()) {
            $companies = Company::where('is_active', true)->get();
        } else {
            $companies = Company::where('id', $companyId)->get();
        }
        
        $departments = Department::where('company_id', $employee->company_id)->get();
        
        $positions = $this->getPositionSuggestions($employee->company_id);
                
        $employee->load(['bankAccounts', 'documents', 'loans' => function($query) {
            $query->orderBy('created_at', 'desc');
        }]);

        $pastEarnings = $employee->payrollItems()
            ->with('payroll')
            ->whereHas('payroll', function ($query) {
                $query->whereIn('status', ['Approved', 'Paid', 'Locked']);
            })
            ->get()
            ->sortByDesc(fn ($item) => $item->payroll->period_end)
            ->values();

        return view('employees.edit', compact('employee', 'companies', 'departments', 'positions', 'pastEarnings'));
    }

    // Update the specified employee
    public function update(UpdateEmployeeRequest $request, Employee $employee)
    {
        $user = auth()->user();
        
        if (!$user->isSuperAdmin()) {
            if (!$user->canViewEmployee($employee)) {
                abort(403, 'You are not authorized to update this employee.');
            }
        }
        
        $data = $request->validated();

        $data['first_name'] = $request->first_name;
        $data['middle_name'] = $request->middle_name;
        $data['last_name'] = $request->last_name;
        $data['extension_name'] = $request->extension_name;

        $fullName = $request->first_name;
        if ($request->middle_name) {
            $fullName .= ' ' . $request->middle_name;
        }
        $fullName .= ' ' . $request->last_name;
        if ($request->extension_name) {
            $fullName .= ' ' . $request->extension_name;
        }

        $data['full_name'] = $fullName;
        $data['position'] = trim($request->position);
        $data['position_id'] = null;
        
        // Ensure workshift is always passed into data array for update
        $data['workshift'] = $request->input('workshift');
        
        $data['allowance'] = $request->allowance ?? 0;

        $oldRate = $employee->hourly_rate;
        $newRate = $request->hourly_rate;

        if ($request->fortnight_hours === 'custom') {
            $data['fortnight_hours'] = $request->filled('custom_fortnight_hours')
                ? (int) $request->custom_fortnight_hours
                : null;
        } elseif ($request->fortnight_hours === '' || $request->fortnight_hours === null) {
            $data['fortnight_hours'] = null;
        } else {
            $data['fortnight_hours'] = (int) $request->fortnight_hours;
        }

        $fortnightHours = $data['fortnight_hours'] ?? ($employee->company?->regular_hours ?? 84);
        
        if ($request->filled('monthly_salary') && $request->monthly_salary > 0) {
            $preciseFortnightlyBase = ($request->monthly_salary * 12) / 26;
            $data['hourly_rate'] = round($preciseFortnightlyBase / $fortnightHours, 2);
            $data['monthly_salary'] = $request->monthly_salary;
            $data['base_salary'] = round($preciseFortnightlyBase, 2);
        } else if ($request->filled('hourly_rate') && $request->hourly_rate > 0) {
            $monthlyHours = ($fortnightHours * 26) / 12;
            $data['monthly_salary'] = round($request->hourly_rate * $monthlyHours, 2);
            $data['hourly_rate'] = $request->hourly_rate;
            $data['base_salary'] = round($request->hourly_rate * $fortnightHours, 2);
        }

        if ($request->hasFile('photo')) {
            if ($employee->photo_path) {
                Storage::disk(config('filesystems.employee_media_disk'))->delete($employee->photo_path);
            }
            $data['photo_path'] = $request->file('photo')->store('employees/photos', config('filesystems.employee_media_disk'));
        }

        $employee->update($data);

        if ($oldRate != $newRate && $newRate > 0) {
            $increasePercentage = $oldRate > 0 
                ? (($newRate - $oldRate) / $oldRate) * 100 
                : 0;

            \App\Models\PayIncreaseHistory::create([
                'employee_id' => $employee->id,
                'previous_rate' => $oldRate,
                'new_rate' => $newRate,
                'increase_percentage' => $increasePercentage,
                'increase_date' => now(),
                'reason' => $request->pay_raise_reason ?? 'Salary adjustment',
                'approved_by' => auth()->id()
            ]);
        }

        if ($request->input('bank_toggle') == 'on') {
            if ($request->has('bank_accounts')) {
                $employee->bankAccounts()->delete();
                
                foreach ($request->bank_accounts as $index => $account) {
                    if (!empty($account['account_number'])) {
                        $isPreferred = false;
                        if ($request->input('preferred_account') == $index) {
                            $isPreferred = true;
                        }
                        
                        BankAccount::create([
                            'employee_id' => $employee->id,
                            'account_name' => $account['account_name'],
                            'account_number' => $account['account_number'],
                            'bank_name' => $account['bank_name'],
                            'bsb_code' => $account['bsb_code'],
                            'is_preferred' => $isPreferred,
                            'priority' => $index + 1,
                            'is_active' => true
                        ]);
                    }
                }
            }
        } else {
            $employee->bankAccounts()->delete();
        }

        if ($request->input('action') === 'update_stay') {
            return redirect()->route('employees.edit', $employee)
                ->with('success', 'Employee updated successfully. Continue editing?');
        }

        return redirect()->route('employees.index')
            ->with('success', 'Employee updated successfully.');
    }

    // Delete the specified employee
    public function destroy(Employee $employee)
    {
        $user = auth()->user();
        
        if (!$user->isSuperAdmin()) {
            if (!$user->canViewEmployee($employee)) {
                abort(403, 'You are not authorized to delete this employee.');
            }
        }
        
        if ($employee->photo_path) {
            Storage::disk(config('filesystems.employee_media_disk'))->delete($employee->photo_path);
        }
        $employee->delete();

        return redirect()->route('employees.index')
            ->with('success', 'Employee deleted successfully.');
    }

    /** Return an employee photo without requiring a public storage symlink. */
    public function photo(Employee $employee)
    {
        $user = auth()->user();

        if (!$user->isSuperAdmin() && !$user->canViewEmployee($employee)) {
            abort(403, 'You are not authorized to view this employee photo.');
        }

        abort_unless(
            $employee->photo_path && Storage::disk(config('filesystems.employee_media_disk'))->exists($employee->photo_path),
            404
        );

        return Storage::disk(config('filesystems.employee_media_disk'))->response($employee->photo_path, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function document(Employee $employee, $documentId)
    {
        $user = auth()->user();
        abort_unless($user->isSuperAdmin() || $user->canViewEmployee($employee), 403);

        $document = $employee->documents()->findOrFail($documentId);
        $disk = Storage::disk('public');
        abort_unless($disk->exists($document->file_path), 404);

        return $disk->response($document->file_path, $document->file_name, [
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function uploadDocument(Request $request, Employee $employee)
    {
        $user = auth()->user();
        
        if (!$user->isSuperAdmin()) {
            if (!$user->canViewEmployee($employee)) {
                abort(403, 'You are not authorized to upload documents for this employee.');
            }
        }
        
        $validator = validator($request->all(), [
            'document' => 'required|file|max:10240',
            'document_name' => 'required|string|max:255',
            'document_type' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return redirect()->route('employees.edit', $employee->id)
                ->with('document_error', 'Validation failed: ' . $validator->errors()->first());
        }

        try {
            $path = $request->file('document')->store('employees/documents/' . $employee->id, 'public');

            $employee->documents()->create([
                'document_name' => $request->document_name,
                'document_type' => $request->document_type ?? 'Other',
                'file_path' => $path,
                'file_name' => $request->file('document')->getClientOriginalName(),
                'mime_type' => $request->file('document')->getMimeType(),
                'file_size' => $request->file('document')->getSize(),
                'uploaded_by' => auth()->id()
            ]);

            return redirect()->route('employees.edit', $employee->id)
                ->with('document_success', 'Document "' . $request->document_name . '" uploaded successfully!');
                    
        } catch (\Exception $e) {
            return redirect()->route('employees.edit', $employee->id)
                ->with('document_error', 'Error uploading document: ' . $e->getMessage());
        }
    }

    // Get expiring documents
    public function getExpiringDocuments()
    {
        $user = auth()->user();
        $companyId = $this->getCompanyId();
        $allowedTypes = $user->getAllowedEmployeeTypes();
        
        $employees = Employee::where('company_id', $companyId)
            ->active()
            ->whereIn('employee_type', $allowedTypes)
            ->where(function($query) {
                $query->where('passport_expiry', '<=', now()->addDays(90))
                      ->orWhere('visa_expiry', '<=', now()->addDays(90))
                      ->orWhere('work_permit_expiry', '<=', now()->addDays(90));
            })
            ->get(['id', 'full_name', 'employee_number', 'passport_expiry', 'visa_expiry', 'work_permit_expiry']);

        return response()->json($employees);
    }

    public function destroyDocument(Employee $employee, $documentId)
    {
        $user = auth()->user();
        
        if (!$user->isSuperAdmin()) {
            if (!$user->canViewEmployee($employee)) {
                abort(403, 'You are not authorized to delete documents for this employee.');
            }
        }
        
        try {
            $document = $employee->documents()->findOrFail($documentId);
            
            if (Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }
            
            $document->delete();
            
            return redirect()->route('employees.edit', $employee->id)
                ->with('document_success', 'Document deleted successfully!');
                
        } catch (\Exception $e) {
            return redirect()->route('employees.edit', $employee->id)
                ->with('document_error', 'Error deleting document: ' . $e->getMessage());
        }
    }
}
