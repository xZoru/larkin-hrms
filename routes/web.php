<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EmployeeController;
use Illuminate\Http\Request;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\LoanRequestController;
use App\Http\Controllers\ABAGeneratorController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\TaxTableController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\FortnightController;
use App\Http\Controllers\MinimumWageRateController;
use App\Http\Controllers\CompanyBankDetailsController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemoController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\EmployeeSettlementPaymentController;
use App\Http\Controllers\BranchController;
use App\Http\Middleware\SuperAdminMiddleware;

// OR if using the route group:

Route::middleware(['auth'])->prefix('tax-tables')->name('tax-tables.')->group(function () {
    Route::get('/', [TaxTableController::class, 'index'])->name('index');
    // ... etc
});



Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


// ABA Routes
Route::prefix('aba')->name('aba.')->middleware(['auth'])->group(function () {
    Route::get('/', [ABAGeneratorController::class, 'index'])->name('index');
    Route::post('/generate', [ABAGeneratorController::class, 'generate'])->name('generate');
    Route::get('/show/{id}', [ABAGeneratorController::class, 'show'])->name('show');
    Route::get('/download/{id}', [ABAGeneratorController::class, 'download'])->name('download');
    Route::get('/history', [ABAGeneratorController::class, 'history'])->name('history');
    Route::get('/preview/{id}', [ABAGeneratorController::class, 'preview'])->name('preview');
    Route::delete('/delete/{id}', [ABAGeneratorController::class, 'destroy'])->name('destroy');
    Route::post('/save-manual-entries', [ABAGeneratorController::class, 'saveManualEntries'])->name('save.manual.entries');
    Route::delete('/delete-manual-entry/{payrollItemId}', [ABAGeneratorController::class, 'deleteManualEntry'])->name('delete.manual.entry');
    Route::get('/preview-payroll/{payrollId}', [ABAGeneratorController::class, 'previewPayroll'])->name('preview.payroll');
    Route::post('/save-all-entries', [ABAGeneratorController::class, 'saveAllEntries'])->name('save.all.entries'); // ✅ ADD THIS
    
    Route::get('/api/payrolls-by-company', [ABAGeneratorController::class, 'getPayrollsByCompany'])->name('api.payrolls.by-company');
    Route::get('/export-excel/{id}', [ABAGeneratorController::class, 'exportExcel'])->name('export.excel');
});
// ============ EMPLOYEE ROUTES ============
Route::middleware(['auth', 'company.access'])->group(function () {
    Route::get('employees/{employee}/photo', [EmployeeController::class, 'photo'])->name('employees.photo');
    Route::get('employees/{employee}/documents/{document}/view', [EmployeeController::class, 'document'])->name('employees.document.view');
    Route::resource('employees', EmployeeController::class);
    Route::patch('employees/{employee}/notes', [EmployeeController::class, 'updateNotes'])->name('employees.notes.update');
    Route::get('employees/{employee}/assignments/create', [EmployeeController::class, 'createAssignment'])->name('employees.assignments.create');
    Route::post('employees/{employee}/assignments', [EmployeeController::class, 'storeAssignment'])->name('employees.assignments.store');
    Route::delete('employees/{employee}/assignments/{assignment}', [EmployeeController::class, 'destroyAssignment'])->name('employees.assignments.destroy');
    Route::post('employees/{employee}/documents', [EmployeeController::class, 'uploadDocument'])->name('employees.upload-document');
    Route::get('employees/expiring-documents', [EmployeeController::class, 'getExpiringDocuments'])->name('employees.expiring-documents');
    Route::delete('employees/{employee}/documents/{document}', [EmployeeController::class, 'destroyDocument'])
    ->name('employees.document.destroy');
});

// ============ MEMO ISSUANCE ============
Route::middleware(['auth', 'company.access'])->prefix('memos')->name('memos.')->group(function () {
    Route::get('/letters/create', [LetterController::class, 'create'])->name('letters.create');
    Route::post('/letters', [LetterController::class, 'store'])->name('letters.store');
    Route::get('/letters/{letterIssuance}/document', [LetterController::class, 'document'])->name('letters.document');
    Route::post('/letter-templates', [LetterController::class, 'templates'])->name('letters.templates.store');
    Route::get('/', [MemoController::class, 'index'])->name('index');
    Route::get('/create', [MemoController::class, 'create'])->name('create');
    Route::get('/templates', [MemoController::class, 'templates'])->name('templates.index');
    Route::post('/templates', [MemoController::class, 'storeTemplate'])->name('templates.store');
    Route::put('/templates/{memoTemplate}', [MemoController::class, 'updateTemplate'])->name('templates.update');
    Route::delete('/templates/{memoTemplate}', [MemoController::class, 'destroyTemplate'])->name('templates.destroy');
    Route::post('/', [MemoController::class, 'store'])->name('store');
    Route::get('/{disciplineRecord}/edit', [MemoController::class, 'edit'])->name('edit');
    Route::put('/{disciplineRecord}', [MemoController::class, 'update'])->name('update');
    Route::delete('/{disciplineRecord}', [MemoController::class, 'destroy'])->name('destroy');
    Route::get('/{disciplineRecord}/document', [MemoController::class, 'document'])->name('document');
});

// ============ API ROUTES ============
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// ============ COMPANY ROUTES ============
Route::post('/company/switch/{company}', [CompanyController::class, 'switch'])
    ->middleware(['auth'])
    ->name('company.switch');

// ============ ATTENDANCE ROUTES ============
Route::middleware(['auth'])->group(function () {
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('/attendance/summary', [AttendanceController::class, 'summary'])->name('attendance.summary');
    Route::post('/attendance/summary/bulk-update', [AttendanceController::class, 'summaryBulkUpdate'])->name('attendance.summary.bulk-update');
    Route::post('/attendance/bulk-update', [AttendanceController::class, 'bulkUpdate'])->name('attendance.bulk.update');
    Route::delete('/attendance/{log}', [AttendanceController::class, 'destroy'])->name('attendance.destroy');
    Route::get('/employees/{employee}/attendance', [AttendanceController::class, 'show'])->name('employees.attendance');
    Route::get('/attendance/export', [AttendanceController::class, 'export'])->name('attendance.export');
});

Route::middleware(['auth', 'company.access'])->prefix('branches')->name('branches.')->group(function () {
    Route::get('/', [BranchController::class, 'index'])->name('index');
    Route::post('/', [BranchController::class, 'store'])->name('store');
    Route::delete('/{branch}', [BranchController::class, 'destroy'])->name('destroy');
});

// ============ PAYROLL ROUTES ============
Route::middleware(['auth'])->group(function () {
    Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
    Route::get('/payroll/create', [PayrollController::class, 'create'])->name('payroll.create');
    Route::post('/payroll', [PayrollController::class, 'store'])->name('payroll.store');
    Route::get('/payroll/summary', [PayrollController::class, 'summary'])->name('payroll.summary');
    Route::get('/payroll/export-all-excel', [PayrollController::class, 'exportAllExcel'])->name('payroll.export-all-excel');
    Route::patch('/payroll-items/{payrollItem}/allowance', [PayrollController::class, 'updateAllowance'])->name('payroll-items.allowance.update');
    Route::post('/payroll/{payroll}/approve', [PayrollController::class, 'approve'])->name('payroll.approve');
    Route::get('/payroll/{payroll}/export-aba', [PayrollController::class, 'exportABA'])->name('payroll.export-aba');
    Route::delete('/payroll/{payroll}', [PayrollController::class, 'destroy'])->name('payroll.destroy');
    Route::post('/payroll/summary/bulk-update', [PayrollController::class, 'summaryBulkUpdate'])
    ->name('payroll.summary.bulk-update');
    Route::post('/payroll/calculate-tax', [PayrollController::class, 'calculateTax'])
    ->name('payroll.calculate-tax');
    Route::get('/payroll/{payroll}/export-excel', [PayrollController::class, 'exportExcel'])
    ->name('payroll.export-excel');
    Route::post('/payroll/{payroll}/update-status', [PayrollController::class, 'updateStatus'])
    ->name('payroll.update-status');
    Route::post('/payroll/{payroll}/minimum-wage-review', [PayrollController::class, 'acknowledgeMinimumWage'])
    ->name('payroll.minimum-wage-review');

    Route::get('/settlement-payments', [EmployeeSettlementPaymentController::class, 'index'])->name('settlements.index');
    Route::get('/final-pay', [EmployeeSettlementPaymentController::class, 'createFinalPay'])->name('settlements.final-pay.create');
    Route::post('/final-pay', [EmployeeSettlementPaymentController::class, 'storeFinalPay'])->name('settlements.final-pay.store');
    Route::get('/annual-leave-pay', [EmployeeSettlementPaymentController::class, 'createAnnualLeavePay'])->name('settlements.annual-leave-pay.create');
    Route::post('/annual-leave-pay', [EmployeeSettlementPaymentController::class, 'storeAnnualLeavePay'])->name('settlements.annual-leave-pay.store');
    Route::get('/settlement-payments/{payment}/download', [EmployeeSettlementPaymentController::class, 'download'])->name('settlements.download');
});

// ============ LOAN REQUESTS ROUTES ============
Route::middleware(['auth'])->group(function () {
    // Main CRUD routes
    Route::get('/loan-management', [LoanRequestController::class, 'management'])->name('loan-management.index');
    Route::get('/loan-requests', [LoanRequestController::class, 'index'])->name('loan-requests.index');
    Route::get('/loan-requests/create', [LoanRequestController::class, 'create'])->name('loan-requests.create');
    Route::get('/store-credit', [LoanRequestController::class, 'storeCredit'])->name('store-credit.index');
    Route::post('/store-credit', [LoanRequestController::class, 'storeCreditRequest'])->name('store-credit.store');
    Route::delete('/store-credit/{storeCredit}', [PayrollController::class, 'destroyStoreCredit'])->name('store-credit.destroy');
    Route::post('/loan-requests', [LoanRequestController::class, 'store'])->name('loan-requests.store');
    Route::post('/loan-requests/bulk-approve', [LoanRequestController::class, 'bulkApprove'])->name('loan-requests.bulk-approve');
    Route::post('/loan-requests/bulk-release', [LoanRequestController::class, 'bulkRelease'])->name('loan-requests.bulk-release');
    Route::get('/loan-requests/{loanRequest}/correct-balance', [LoanRequestController::class, 'editBalance'])->name('loan-requests.edit-balance');
    Route::patch('/loan-requests/{loanRequest}/correct-balance', [LoanRequestController::class, 'correctBalance'])->name('loan-requests.correct-balance');
    Route::get('/loan-requests/{loanRequest}/edit', [LoanRequestController::class, 'edit'])->name('loan-requests.edit');
    Route::put('/loan-requests/{loanRequest}', [LoanRequestController::class, 'update'])->name('loan-requests.update');
    Route::get('/loan-requests/{loanRequest}', [LoanRequestController::class, 'show'])->name('loan-requests.show');
    Route::delete('/loan-requests/{loanRequest}', [LoanRequestController::class, 'destroy'])->name('loan-requests.destroy');
    
    // Status update routes
    Route::post('/loan-requests/{loanRequest}/approve', [LoanRequestController::class, 'approve'])->name('loan-requests.approve');
    Route::post('/loan-requests/{loanRequest}/release', [LoanRequestController::class, 'release'])->name('loan-requests.release');
    Route::post('/loan-requests/{loanRequest}/reject', [LoanRequestController::class, 'reject'])->name('loan-requests.reject');
    Route::post('/loan-requests/{loanRequest}/hold', [LoanRequestController::class, 'hold'])->name('loan-requests.hold');
    
    // Payment routes
    Route::get('/loan-requests/{loanRequest}/payments', [LoanRequestController::class, 'paymentHistory'])->name('loan-requests.payments');
    Route::post('/loan-requests/{loanRequest}/payment', [LoanRequestController::class, 'addManualPayment'])->name('loan-requests.add-payment');
    
    // Bulk operation
    Route::post('/loan-requests/bulk', [LoanRequestController::class, 'bulkStore'])->name('loan-requests.bulk-store');
    
    // Employee specific
    Route::get('/my-loans', [LoanRequestController::class, 'myLoans'])->name('loan-requests.my-loans');
});

// ============ API ROUTES FOR AJAX ============
Route::middleware(['auth'])->group(function () {
    Route::get('/api/employees/search', [LoanRequestController::class, 'searchEmployees'])->name('api.employees.search');
    Route::get('/api/employees/{employee}/loans', [LoanRequestController::class, 'employeeLoans'])->name('api.employee.loans');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
    Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
});

Route::middleware(['auth'])->prefix('tax-tables')->name('tax-tables.')->group(function () {
    Route::get('/', [TaxTableController::class, 'index'])->name('index');
    Route::get('/create', [TaxTableController::class, 'create'])->name('create');
    Route::post('/', [TaxTableController::class, 'store'])->name('store');
    Route::get('/{taxTable}/edit', [TaxTableController::class, 'edit'])->name('edit');
    Route::put('/{taxTable}', [TaxTableController::class, 'update'])->name('update');
    Route::delete('/{taxTable}', [TaxTableController::class, 'destroy'])->name('destroy');
    Route::post('/{taxTable}/toggle', [TaxTableController::class, 'toggle'])->name('toggle');
});

// ============ HOLIDAYS ROUTES ============
Route::middleware(['auth'])->prefix('holidays')->name('holidays.')->group(function () {
    Route::get('/', [HolidayController::class, 'index'])->name('index');
    Route::get('/create', [HolidayController::class, 'create'])->name('create');
    Route::post('/', [HolidayController::class, 'store'])->name('store');
    Route::get('/{holiday}/edit', [HolidayController::class, 'edit'])->name('edit');
    Route::put('/{holiday}', [HolidayController::class, 'update'])->name('update');
    Route::delete('/{holiday}', [HolidayController::class, 'destroy'])->name('destroy');
    Route::post('/{holiday}/toggle', [HolidayController::class, 'toggle'])->name('toggle');
});
// ============ FORTNIGHTS ROUTES ============
Route::middleware(['auth', 'can:view-payroll'])->prefix('fortnights')->name('fortnights.')->group(function () {
    Route::get('/', [FortnightController::class, 'index'])->name('index');
    Route::get('/suggest', [FortnightController::class, 'suggest'])->name('suggest');
    Route::post('/', [FortnightController::class, 'store'])->name('store');
    Route::delete('/year/{year}', [FortnightController::class, 'destroyYear'])->whereNumber('year')->name('destroy-year');
});

// ============ MINIMUM WAGE ROUTES ============
Route::middleware(['auth', 'can:view-payroll'])->prefix('minimum-wage')->name('minimum-wage.')->group(function () {
    Route::get('/', [MinimumWageRateController::class, 'index'])->name('index');
    Route::post('/', [MinimumWageRateController::class, 'store'])->name('store');
    Route::delete('/{minimumWageRate}', [MinimumWageRateController::class, 'destroy'])->name('destroy');
});

// ============ COMPANY BANK DETAILS ROUTES ============
Route::middleware(['auth'])->prefix('company-bank-details')->name('company-bank-details.')->group(function () {
    Route::get('/', [CompanyBankDetailsController::class, 'index'])->name('index');
    Route::get('/{company}/edit', [CompanyBankDetailsController::class, 'edit'])->name('edit');
    Route::put('/{company}', [CompanyBankDetailsController::class, 'update'])->name('update');
});

//=========== REPORT ROUTES ============
Route::middleware(['auth'])->group(function () {
        // NASFUND Report
    Route::get('/reports/nasfund', [ReportController::class, 'nasfundIndex'])->name('reports.nasfund.index');
    Route::post('/reports/nasfund/export', [ReportController::class, 'exportNasfund'])->name('reports.nasfund.export');
    Route::get('/reports/swt', [ReportController::class, 'swtIndex'])->name('reports.swt.index');
    Route::post('/reports/swt/export', [ReportController::class, 'exportSwt'])->name('reports.swt.export');
    Route::get('/reports/earnings', [ReportController::class, 'earningsIndex'])->name('reports.earnings.index');
    Route::post('/reports/earnings/export', [ReportController::class, 'exportEarnings'])->name('reports.earnings.export');
    Route::get('/reports/profile', [ReportController::class, 'profileIndex'])->name('reports.profile.index');
    Route::post('/reports/profile/export', [ReportController::class, 'exportProfile'])->name('reports.profile.export');
});

// ============ LEAVE MANAGEMENT ============
Route::prefix('leave')->name('leave.')->middleware(['auth'])->group(function () {
    Route::get('/', [LeaveController::class, 'index'])->name('index');
    Route::get('/create', [LeaveController::class, 'create'])->name('create');
    Route::post('/', [LeaveController::class, 'store'])->name('store');
    Route::get('/{leaveRequest}', [LeaveController::class, 'show'])->name('show');
    Route::get('/{leaveRequest}/edit', [LeaveController::class, 'edit'])->name('edit');
    Route::put('/{leaveRequest}', [LeaveController::class, 'update'])->name('update');
    Route::delete('/{leaveRequest}', [LeaveController::class, 'destroy'])->name('destroy');
    Route::post('/{leaveRequest}/approve', [LeaveController::class, 'approve'])->name('approve');
    Route::post('/{leaveRequest}/reject', [LeaveController::class, 'reject'])->name('reject');
    Route::post('/{leaveRequest}/cancel', [LeaveController::class, 'cancel'])->name('cancel');
    Route::get('/api/balance', [LeaveController::class, 'getBalance'])->name('api.balance');
});

// ============ BACKUP ROUTES ============
Route::middleware(['auth'])->prefix('backup')->name('backup.')->group(function () {
    Route::get('/', [BackupController::class, 'index'])->name('index');
    Route::post('/create', [BackupController::class, 'create'])->name('create');
    Route::get('/download/{filename}', [BackupController::class, 'download'])->name('download');
    Route::post('/restore', [BackupController::class, 'restore'])->name('restore');
    Route::delete('/{filename}', [BackupController::class, 'destroy'])->name('destroy');
});

// ============ USER MANAGEMENT - SUPER ADMIN ONLY ============
Route::middleware(['auth', SuperAdminMiddleware::class])
    ->prefix('users')
    ->name('users.')
    ->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{user}', [UserController::class, 'show'])->name('show');
        Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
        Route::post('/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('toggle-active');
    });

// Print Payslips
Route::get('/payroll/{payroll}/print-payslips/{type}', [PayrollController::class, 'printPayslips'])
    ->name('payroll.print-payslips')
    ->where('type', 'national|expatriate');


// Print Signing
Route::get('/payroll/{payroll}/print-signing', [PayrollController::class, 'printSigning'])->name('payroll.print-signing');
    
require __DIR__.'/auth.php';
