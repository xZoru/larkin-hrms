@extends('layouts.app')

@section('header')
    <div class="flex items-center justify-between">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Minimum Wage
        </h2>
        <div class="text-sm text-gray-500">
            Management / Minimum Wage
        </div>
    </div>
@endsection

@section('content')
<style>
    .mw-header { background: linear-gradient(135deg, #1a1f36 0%, #2d3555 100%); border-radius: 10px; padding: 20px 24px; color: white; margin-bottom: 24px; }
    .mw-header .header-title { font-size: 20px; font-weight: 700; letter-spacing: 0.5px; }
    .mw-header .header-subtitle { font-size: 14px; color: #a0aec0; }
    .mw-card { background: white; border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.04); overflow: hidden; }
    .mw-card .card-title { font-size: 14px; font-weight: 700; color: #1a1f36; padding: 14px 18px; border-bottom: 1px solid #f1f5f9; }
    .mw-card .card-body { padding: 18px; }
    .form-label { display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px; }
    .form-input { width: 100%; border: 1px solid #d1d5db; border-radius: 8px; padding: 8px 10px; font-size: 14px; }
    .form-input:focus { outline: none; border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.15); }
    .form-help { font-size: 11px; color: #94a3b8; margin-top: 4px; }
    .btn-add { background: #4f46e5; color: white; padding: 10px 20px; border-radius: 8px; font-weight: 600; font-size: 14px; border: none; cursor: pointer; width: 100%; }
    .btn-add:hover { background: #4338ca; }
    .btn-action { padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: 500; border: none; cursor: pointer; }
    .btn-action.delete { background: #fee2e2; color: #991b1b; }
    .btn-action:disabled { opacity: 0.5; cursor: not-allowed; }
    .table-mw { font-size: 13px; width: 100%; }
    .table-mw thead th { background: #f1f5f9; color: #475569; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600; padding: 9px 12px; border-bottom: 2px solid #e2e8f0; text-align: left; white-space: nowrap; }
    .table-mw tbody td { padding: 8px 12px; border-bottom: 1px solid #f1f5f9; }
    .table-mw tr.is-current td { background: #eef2ff; }
    .badge { font-size: 10px; font-weight: 600; padding: 2px 8px; border-radius: 10px; display: inline-block; }
    .badge.current { background: #e0e7ff; color: #3730a3; }
    .badge.future { background: #fef3c7; color: #92400e; }
    .badge.locked { background: #f1f5f9; color: #64748b; }
    .alert-custom { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; }
    .alert-custom.alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
    .alert-custom.alert-danger { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
    .info-box { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; border-radius: 8px; padding: 10px 12px; font-size: 12px; line-height: 1.5; }
</style>

@php
    $today = now()->toDateString();
    $currentRate = $rates->first(fn ($rate) => $rate->effective_from->toDateString() <= $today);
@endphp

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="mw-header">
            <div class="header-title"><i class="fas fa-balance-scale text-indigo-300 mr-2"></i> National Minimum Wage</div>
            <div class="header-subtitle mt-1">
                Effective-dated minimum hourly rates used to check National employees' regular pay.
                @if($currentRate)
                    Current rate: <strong class="text-white">K {{ number_format($currentRate->hourly_rate, 2) }}/hour</strong>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div class="alert-custom alert-success"><i class="fas fa-check-circle mr-1"></i> {{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert-custom alert-danger">
                @foreach($errors->all() as $error)
                    <div><i class="fas fa-exclamation-circle mr-1"></i> {{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="mw-card lg:col-span-1 self-start">
                <div class="card-title"><i class="fas fa-plus-circle text-indigo-500 mr-1"></i> Add Rate</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('minimum-wage.store') }}">
                        @csrf
                        <div class="mb-4">
                            <label class="form-label" for="mw-date">Effective From</label>
                            <input type="date" name="effective_from" id="mw-date" class="form-input" value="{{ old('effective_from') }}" required>
                            <div class="form-help">The rate applies from this date until the next rate starts.</div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="mw-rate">Hourly Rate (K)</label>
                            <input type="number" step="0.01" min="0.01" name="hourly_rate" id="mw-rate" class="form-input" value="{{ old('hourly_rate') }}" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="mw-notes">Notes / Determination Reference</label>
                            <input type="text" name="notes" id="mw-notes" class="form-input" maxlength="255" value="{{ old('notes') }}">
                        </div>
                        <button type="submit" class="btn-add"><i class="fas fa-save mr-1"></i> Add Rate</button>
                    </form>

                    <div class="info-box mt-4">
                        Only add a rate once it has been officially determined. Payroll applies it to National employees' regular hours worked on or after the effective date; a fortnight that spans the change is split by date.
                        @if($lockedUntil)
                            <br>Rates up to <strong>{{ \Carbon\Carbon::parse($lockedUntil)->format('d/m/Y') }}</strong> are locked by approved payrolls.
                        @endif
                    </div>
                </div>
            </div>

            <div class="mw-card lg:col-span-2">
                <div class="card-title"><i class="fas fa-list text-indigo-500 mr-1"></i> Rate History</div>
                <div class="overflow-x-auto">
                    <table class="table-mw">
                        <thead>
                            <tr>
                                <th>Effective From</th>
                                <th>Hourly Rate</th>
                                <th>Notes</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rates as $rate)
                                @php
                                    $isCurrent = $currentRate && $rate->id === $currentRate->id;
                                    $isLocked = $lockedUntil && $rate->effective_from->toDateString() <= $lockedUntil;
                                @endphp
                                <tr class="{{ $isCurrent ? 'is-current' : '' }}">
                                    <td>{{ $rate->effective_from->format('d/m/Y') }}</td>
                                    <td><strong>K {{ number_format($rate->hourly_rate, 2) }}</strong></td>
                                    <td class="text-gray-600">{{ $rate->notes }}</td>
                                    <td>
                                        @if($isCurrent)<span class="badge current">Current</span>@endif
                                        @if($rate->effective_from->toDateString() > $today)<span class="badge future">Upcoming</span>@endif
                                        @if($isLocked)<span class="badge locked">Locked</span>@endif
                                    </td>
                                    <td class="text-right">
                                        <form method="POST" action="{{ route('minimum-wage.destroy', $rate) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-action delete" @disabled($isLocked)
                                                title="{{ $isLocked ? 'Applies to an approved payroll period' : 'Delete this rate' }}"
                                                onclick="return confirm('Delete the K {{ number_format($rate->hourly_rate, 2) }} rate effective {{ $rate->effective_from->format('d/m/Y') }}?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-gray-500" style="padding: 40px;">
                                        No minimum wage rates configured. Payroll will not run minimum wage checks.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
