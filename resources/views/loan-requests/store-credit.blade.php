@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold">Store Credit</h1>
        <p class="text-gray-600">Create a store credit request. The full amount will be deducted from the employee’s next fortnightly pay.</p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded bg-green-100 px-4 py-3 text-green-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded bg-red-100 px-4 py-3 text-red-800">{{ $errors->first() }}</div>
    @endif

    <div class="mb-8 rounded-lg bg-white p-6 shadow">
        <h2 class="mb-4 text-lg font-medium">New Store Credit Request</h2>
        <form id="storeCreditForm" method="POST" action="{{ route('store-credit.store') }}" class="grid gap-4 md:grid-cols-3">
            @csrf
            <div class="block text-sm">
                <label for="employeeSearch">Employee</label>
                <div id="employeeSearchWrapper" class="relative mt-1">
                    <input id="employeeSearch" type="text" autocomplete="off" placeholder="Type employee name or ID" required class="w-full rounded border-gray-300">
                    <input id="employeeId" type="hidden" name="employee_id" value="{{ old('employee_id') }}">
                    <div id="employeeResults" class="absolute z-10 mt-1 max-h-56 w-full overflow-y-auto rounded border bg-white shadow" hidden></div>
                </div>
            </div>
            <label class="block text-sm">Store Credit Amount (K)
                <input name="amount" type="number" min="1" step="0.01" value="{{ old('amount') }}" required class="mt-1 w-full rounded border-gray-300">
            </label>
            <div class="flex flex-col items-start justify-end gap-2"><p class="text-xs text-gray-500">Deducted in full in the coming fortnight.</p><button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Submit Request</button></div>
        </form>
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50"><tr><th class="p-3">Employee</th><th class="p-3">Type</th><th class="p-3 text-right">Amount</th><th class="p-3 text-right">Deduction / FN</th><th class="p-3 text-right">Balance</th><th class="p-3">Status</th><th class="p-3">Date</th><th class="p-3">Actions</th></tr></thead>
            <tbody>
            @forelse($storeCredits as $credit)
                <tr class="border-t"><td class="p-3">{{ $credit->employee->full_name }}</td><td class="p-3">Store Credit</td><td class="p-3 text-right">K {{ number_format($credit->amount, 2) }}</td><td class="p-3 text-right">K {{ number_format($credit->deduction_per_cutoff, 2) }}</td><td class="p-3 text-right">K {{ number_format($credit->remaining_balance, 2) }}</td><td class="p-3">{{ $credit->status }}</td><td class="p-3">{{ $credit->created_at->format('d M Y') }}</td>
                    <td class="p-3"><div class="flex gap-2">
                        @if($credit->status === 'Pending')
                            <form method="POST" action="{{ route('loan-requests.approve', $credit) }}">@csrf<button class="text-green-700" type="submit">Approve</button></form>
                        @endif
                        @if($credit->status === 'Approved')
                            <form method="POST" action="{{ route('loan-requests.release', $credit) }}">@csrf<button class="text-blue-700" type="submit">Release</button></form>
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="8" class="p-6 text-center text-gray-500">No store credit requests yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $storeCredits->links() }}</div>
    </div>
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
            button.className = 'block w-full px-3 py-2 text-left hover:bg-gray-100';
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
