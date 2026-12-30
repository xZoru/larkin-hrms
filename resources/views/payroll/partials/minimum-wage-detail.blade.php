{{-- Minimum wage breakdown for one payroll item. $mw = details.minimum_wage --}}
@php
    $employee = $item->employee;
    $segments = $mw['segments'] ?? [];
    $fmtDate = fn ($date) => \Carbon\Carbon::parse($date)->format('d M Y');
    $baseRegular = $mw['base_regular_pay'] ?? null;
@endphp
<div class="mw-detail-inner">
    <div class="mw-detail-head">
        <strong>{{ $employee->employee_number ?? '' }} — {{ $employee->full_name ?? '' }}</strong>
        <span class="mw-badge mw-{{ \Illuminate\Support\Str::slug($mw['status']) }}" style="cursor:default;">{{ $mw['status'] }}</span>
    </div>

    @if($mw['status'] === \App\Services\MinimumWageService::STATUS_UNCHANGED)
        <div class="mw-detail-note">
            Not affected. Employee hourly rate <strong>K {{ number_format($mw['employee_rate'], 2) }}</strong>
            is at or above the applicable minimum wage of <strong>K {{ number_format($mw['minimum_rate'], 2) }}</strong>.
        </div>
    @endif

    <table class="mw-detail-table">
        <tr><th>Previous hourly rate</th><td>K {{ number_format($mw['employee_rate'], 2) }}</td></tr>
        <tr><th>Applicable minimum wage</th><td>K {{ number_format($mw['minimum_rate'], 2) }}</td></tr>
        @foreach($segments as $segment)
            <tr>
                <th>{{ $fmtDate($segment['start']) }} – {{ $fmtDate($segment['end']) }} <span class="mw-muted">(min. K {{ number_format($segment['minimum_rate'], 2) }})</span></th>
                <td>
                    {{ number_format($segment['hours'], 2) }} h ×
                    K {{ number_format($segment['applicable_rate'], 2) }}
                    = <strong>K {{ number_format($segment['earnings'], 2) }}</strong>
                    @if(($segment['adjustment'] ?? 0) > 0)
                        <span class="mw-muted">(incl. top-up K {{ number_format($segment['adjustment'], 2) }})</span>
                    @endif
                </td>
            </tr>
        @endforeach
        @if($baseRegular !== null)
            <tr><th>Regular earnings at employee rate</th><td>K {{ number_format($baseRegular, 2) }}</td></tr>
        @endif
        <tr><th>Minimum wage adjustment</th><td><strong>K {{ number_format($mw['adjustment'], 2) }}</strong></td></tr>
        <tr><th>Total regular earnings (Basic Pay)</th><td><strong>K {{ number_format($item->basic_pay, 2) }}</strong></td></tr>
        <tr><th>Adjustment effective date</th><td>{{ \Carbon\Carbon::parse($mw['effective_date'])->year <= 2000 ? 'Before first recorded change' : $fmtDate($mw['effective_date']) }}</td></tr>
    </table>

    @if(!empty($mw['reasons']))
        <div class="mw-detail-reasons">
            <strong><i class="fas fa-exclamation-triangle"></i> Review required:</strong>
            <ul>
                @foreach($mw['reasons'] as $reason)
                    <li>{{ $reason }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
