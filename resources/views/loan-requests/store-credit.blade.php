@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold">Store Credit</h1>
        <p class="text-gray-600">Create a fixed store credit request and set its deduction per fortnight.</p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded bg-green-100 px-4 py-3 text-green-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded bg-red-100 px-4 py-3 text-red-800">{{ $errors->first() }}</div>
    @endif

    <div class="mb-8 rounded-lg bg-white p-6 shadow">
        <h2 class="mb-4 text-lg font-medium">New Store Credit Request</h2>
        <form method="POST" action="{{ route('store-credit.store') }}" class="grid gap-4 md:grid-cols-4">
            @csrf
            <label class="block text-sm">Employee
                <select name="employee_id" required class="mt-1 w-full rounded border-gray-300">
                    <option value="">Select employee</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>{{ $employee->full_name }} ({{ $employee->employee_number }})</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm">Fixed Store Credit Amount (K)
                <input name="amount" type="number" min="1" step="0.01" value="{{ old('amount') }}" required class="mt-1 w-full rounded border-gray-300">
            </label>
            <label class="block text-sm">Deduction per Fortnight (K)
                <input name="deduction_per_cutoff" type="number" min="0.01" step="0.01" value="{{ old('deduction_per_cutoff') }}" required class="mt-1 w-full rounded border-gray-300">
            </label>
            <div class="flex items-end"><button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Submit Request</button></div>
        </form>
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50"><tr><th class="p-3">Employee</th><th class="p-3">Type</th><th class="p-3 text-right">Amount</th><th class="p-3 text-right">Deduction / FN</th><th class="p-3 text-right">Balance</th><th class="p-3">Status</th><th class="p-3">Date</th><th class="p-3">Actions</th></tr></thead>
            <tbody>
            @forelse($storeCredits as $credit)
                <tr class="border-t"><td class="p-3">{{ $credit->employee->full_name }}</td><td class="p-3">Fixed Store Credit</td><td class="p-3 text-right">K {{ number_format($credit->amount, 2) }}</td><td class="p-3 text-right">K {{ number_format($credit->deduction_per_cutoff, 2) }}</td><td class="p-3 text-right">K {{ number_format($credit->remaining_balance, 2) }}</td><td class="p-3">{{ $credit->status }}</td><td class="p-3">{{ $credit->created_at->format('d M Y') }}</td>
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
@endsection
