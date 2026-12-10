@extends('layouts.app')

@section('content')
<style>
    .store-credit-page { max-width: 1120px; margin: 0 auto; padding: 8px 0 32px; color: #1f2937; }
    .store-credit-heading { display: flex; align-items: flex-start; gap: 14px; margin-bottom: 24px; }
    .store-credit-heading-icon { display: grid; place-items: center; width: 44px; height: 44px; flex: 0 0 44px; border-radius: 12px; background: #eff6ff; color: #2563eb; font-size: 18px; }
    .store-credit-heading h1 { margin: 0; color: #111827; font-size: 24px; font-weight: 650; letter-spacing: -0.025em; }
    .store-credit-heading p { margin: 4px 0 0; color: #6b7280; font-size: 14px; }
    .store-credit-card { overflow: visible; margin-bottom: 22px; border: 1px solid #e5e7eb; border-radius: 12px; background: #fff; box-shadow: 0 2px 8px rgba(15, 23, 42, .04); }
    .store-credit-card-header { padding: 18px 22px; border-bottom: 1px solid #eef0f3; }
    .store-credit-card-header h2 { margin: 0; color: #111827; font-size: 15px; font-weight: 600; }
    .store-credit-card-header p { margin: 4px 0 0; color: #6b7280; font-size: 13px; }
    .store-credit-form { display: grid; grid-template-columns: minmax(240px, 1.4fr) minmax(180px, .8fr) auto; gap: 18px; align-items: end; padding: 22px; }
    .store-credit-field label { display: block; margin-bottom: 7px; color: #374151; font-size: 13px; font-weight: 600; }
    .store-credit-field input { display: block; width: 100%; height: 42px; border: 1px solid #d1d5db; border-radius: 7px; padding: 0 12px; background: #fff; color: #111827; font: inherit; font-size: 14px; box-shadow: none; transition: border-color .15s, box-shadow .15s; }
    .store-credit-field input:focus { outline: 0; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, .14); }
    .store-credit-hint { margin-top: 7px; color: #6b7280; font-size: 12px; }
    .store-credit-submit { display: inline-flex; height: 42px; align-items: center; justify-content: center; gap: 8px; padding: 0 16px; border: 0; border-radius: 7px; background: #2563eb; color: #fff; font: inherit; font-size: 14px; font-weight: 600; white-space: nowrap; transition: background .15s, transform .15s; }
    .store-credit-submit:hover { background: #1d4ed8; transform: translateY(-1px); }
    .store-credit-alert { margin: 0 0 16px; padding: 12px 15px; border: 1px solid; border-radius: 8px; font-size: 14px; }
    .store-credit-alert.success { border-color: #bbf7d0; background: #f0fdf4; color: #166534; }
    .store-credit-alert.error { border-color: #fecaca; background: #fef2f2; color: #b91c1c; }
    .store-credit-table-wrap { overflow-x: auto; }
    .store-credit-table { width: 100%; margin: 0; border-collapse: collapse; font-size: 13px; }
    .store-credit-table thead { background: #f9fafb; }
    .store-credit-table th { padding: 12px 20px; color: #6b7280; font-size: 11px; font-weight: 600; letter-spacing: .045em; text-align: left; text-transform: uppercase; white-space: nowrap; }
    .store-credit-table td { padding: 14px 20px; border-top: 1px solid #f0f1f3; color: #374151; vertical-align: middle; }
    .store-credit-table tbody tr:hover { background: #fafcff; }
    .store-credit-employee { color: #111827; font-weight: 600; }
    .store-credit-amount { color: #111827; font-variant-numeric: tabular-nums; font-weight: 600; }
    .store-credit-delete { display: inline-flex; align-items: center; gap: 6px; padding: 6px 9px; border: 1px solid #e5e7eb; border-radius: 6px; background: #fff; color: #6b7280; font: inherit; font-size: 12px; transition: all .15s; }
    .store-credit-delete:hover { border-color: #fecaca; background: #fef2f2; color: #b91c1c; }
    .store-credit-locked { color: #9ca3af; font-size: 12px; white-space: nowrap; }
    .store-credit-empty { padding: 40px 20px !important; color: #6b7280 !important; text-align: center; }
    .store-credit-results { position: absolute; z-index: 20; top: calc(100% + 5px); left: 0; width: 100%; max-height: 240px; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 8px; background: #fff; box-shadow: 0 10px 24px rgba(15, 23, 42, .12); }
    .store-credit-result { display: block; width: 100%; padding: 10px 12px; border: 0; background: transparent; color: #374151; text-align: left; font-size: 13px; }
    .store-credit-result:hover, .store-credit-result:focus { outline: 0; background: #eff6ff; color: #1d4ed8; }
    @media (max-width: 700px) { .store-credit-page { padding-top: 0; } .store-credit-form { grid-template-columns: 1fr; gap: 15px; } .store-credit-submit { width: 100%; } .store-credit-table th, .store-credit-table td { padding-right: 14px; padding-left: 14px; } }
</style>
<div class="store-credit-page">
    <div class="store-credit-heading">
        <div class="store-credit-heading-icon"><i class="fas fa-credit-card"></i></div>
        <div>
            <h1>Store Credit</h1>
            <p>Record a credit to be deducted in full from the employee’s next fortnightly pay.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="store-credit-alert success"><i class="fas fa-circle-check mr-2"></i>{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="store-credit-alert error"><i class="fas fa-circle-exclamation mr-2"></i>{{ $errors->first() }}</div>
    @endif

    <section class="store-credit-card">
        <div class="store-credit-card-header">
            <h2>Record store credit</h2>
            <p>The full amount will appear under Others on the next payroll summary.</p>
        </div>
        <form id="storeCreditForm" method="POST" action="{{ route('store-credit.store') }}" class="store-credit-form">
            @csrf
            <div class="store-credit-field">
                <label for="employeeSearch">Employee</label>
                <div id="employeeSearchWrapper" style="position:relative">
                    <input id="employeeSearch" type="text" autocomplete="off" placeholder="Search by name or employee number" required>
                    <input id="employeeId" type="hidden" name="employee_id" value="{{ old('employee_id') }}">
                    <div id="employeeResults" class="store-credit-results" hidden></div>
                </div>
            </div>
            <div class="store-credit-field">
                <label for="storeCreditAmount">Store credit amount</label>
                <input id="storeCreditAmount" name="amount" type="number" min="1" step="0.01" value="{{ old('amount') }}" placeholder="0.00" required>
                <div class="store-credit-hint">Amount in Kina (K), deducted in full.</div>
            </div>
            <button type="submit" class="store-credit-submit"><i class="fas fa-plus"></i> Add store credit</button>
        </form>
    </section>

    <section class="store-credit-card">
        <div class="store-credit-card-header"><h2>Recent entries</h2><p>Store credits entered for this company.</p></div>
        <div class="store-credit-table-wrap"><table class="store-credit-table">
            <thead><tr><th>Employee</th><th style="text-align:right">Amount</th><th>Payrun</th><th>Date entered</th><th></th></tr></thead>
            <tbody>
            @forelse($storeCredits as $credit)
                <tr>
                    <td class="store-credit-employee">{{ $credit->employee->full_name }}</td>
                    <td class="store-credit-amount" style="text-align:right">K {{ number_format($credit->amount, 2) }}</td>
                    <td>{{ $credit->payroll ? 'FN ' . $credit->payroll->fortnight_number : 'Next fortnightly payrun' }}</td>
                    <td>{{ $credit->created_at->format('d M Y') }}</td>
                    <td style="text-align:right">
                        @if(!$credit->payroll || $credit->payroll->status === 'Draft')
                            <form method="POST" action="{{ route('store-credit.destroy', $credit) }}" onsubmit="return confirm('Delete this store credit entry?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="store-credit-delete"><i class="fas fa-trash-can"></i> Delete</button>
                            </form>
                        @else
                            <span class="store-credit-locked" title="This entry is included in a finalized payrun">Finalized</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="store-credit-empty"><i class="fas fa-receipt mb-2 block text-lg text-gray-400"></i>No store credits have been entered yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        @if($storeCredits->hasPages())<div class="p-4">{{ $storeCredits->links() }}</div>@endif
    </section>
</div>
<script>
(() => {
    const input = document.getElementById('employeeSearch');
    const employeeId = document.getElementById('employeeId');
    const results = document.getElementById('employeeResults');
    let timer;
    let controller;

    function closeResults() { results.replaceChildren(); results.hidden = true; }
    function renderEmployees(employees) {
        results.replaceChildren();
        employees.forEach(employee => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'store-credit-result';
            button.textContent = `${employee.employee_number} | ${employee.first_name} ${employee.last_name}`;
            button.addEventListener('click', () => {
                employeeId.value = employee.id;
                input.value = button.textContent;
                closeResults();
            });
            results.appendChild(button);
        });
        results.hidden = employees.length === 0;
    }

    input.addEventListener('input', () => {
        employeeId.value = '';
        clearTimeout(timer);
        if (controller) controller.abort();
        const query = input.value.trim();
        if (query.length < 2) { closeResults(); return; }
        timer = setTimeout(async () => {
            controller = new AbortController();
            try {
                const response = await fetch(`{{ route('api.employees.search') }}?q=${encodeURIComponent(query)}`, { signal: controller.signal });
                if (response.ok && input.value.trim() === query) renderEmployees(await response.json());
            } catch (error) { if (error.name !== 'AbortError') closeResults(); }
        }, 250);
    });

    document.addEventListener('click', event => {
        if (!event.target.closest('#employeeSearchWrapper')) closeResults();
    });
    document.getElementById('storeCreditForm').addEventListener('submit', event => {
        if (!employeeId.value) {
            event.preventDefault();
            input.focus();
            alert('Please choose an employee from the search suggestions.');
        }
    });
})();
</script>
@endsection
