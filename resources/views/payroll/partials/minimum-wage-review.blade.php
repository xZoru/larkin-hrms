{{-- Pre-approval minimum wage review panel for a payrun. --}}
<style>
    .mw-alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 13px; }
    .mw-panel { background: white; border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px 18px; margin-bottom: 20px; font-size: 13px; }
    .mw-panel-title { font-weight: 700; color: #1a1f36; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .mw-stats { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 10px; }
    .mw-stat { border: 1px solid #f1f5f9; background: #f8fafc; border-radius: 8px; padding: 8px 14px; min-width: 120px; }
    .mw-stat .num { font-size: 18px; font-weight: 700; color: #0f172a; }
    .mw-stat .lbl { font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: 0.4px; }
    .mw-review-list { margin-top: 10px; font-size: 12px; color: #92400e; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 8px 12px; }
    .mw-review-list a { color: #92400e; text-decoration: underline; cursor: pointer; }
    .mw-btn-review { background: #4f46e5; color: white; padding: 7px 14px; border-radius: 8px; font-weight: 600; font-size: 12px; border: none; cursor: pointer; }
    .mw-btn-review:hover { background: #4338ca; }
    .mw-reviewed { color: #166534; font-size: 12px; font-weight: 600; }

    .mw-badge { display: inline-flex; align-items: center; gap: 3px; margin-top: 2px; font-size: 8px; font-weight: 700; letter-spacing: 0.3px; padding: 1px 6px; border-radius: 8px; border: 1px solid transparent; cursor: pointer; line-height: 1.5; background: none; }
    .mw-badge i { font-size: 7px; }
    .mw-adjusted { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
    .mw-unchanged { background: #f8fafc; color: #64748b; border-color: #e2e8f0; }
    .mw-review-required { background: #fffbeb; color: #b45309; border-color: #fde68a; }

    .mw-detail-row td { background: #f8fafc !important; padding: 0 !important; }
    .mw-detail-inner { position: sticky; left: 0; max-width: 760px; padding: 10px 14px; font-size: 12px; color: #334155; }
    .mw-detail-head { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }
    .mw-detail-note { margin-bottom: 6px; color: #475569; }
    .mw-detail-table { border-collapse: collapse; }
    .mw-detail-table th { text-align: left; font-weight: 500; color: #64748b; padding: 2px 16px 2px 0; white-space: nowrap; }
    .mw-detail-table td { padding: 2px 0; color: #0f172a; }
    .mw-muted { color: #94a3b8; font-size: 11px; }
    .mw-detail-reasons { margin-top: 8px; color: #92400e; }
    .mw-detail-reasons ul { margin: 2px 0 0 18px; list-style: disc; }
</style>

<div class="mw-panel">
    <div class="mw-panel-title">
        <span><i class="fas fa-balance-scale text-indigo-500 mr-1"></i> Minimum Wage Review <span class="mw-muted">(National employees)</span></span>
        @if($review['acknowledged'])
            <span class="mw-reviewed">
                <i class="fas fa-check-circle"></i>
                Reviewed by {{ $review['acknowledged']['reviewed_by_name'] ?? 'user' }}
                on {{ \Carbon\Carbon::parse($review['acknowledged']['reviewed_at'])->format('d/m/Y H:i') }}
            </span>
        @elseif($review['requires_acknowledgement'])
            <form method="POST" action="{{ route('payroll.minimum-wage-review', $payroll) }}"
                  onsubmit="return confirm('Confirm you have reviewed all minimum wage adjustments for this payroll?')">
                @csrf
                <button type="submit" class="mw-btn-review"><i class="fas fa-clipboard-check"></i> Mark Adjustments as Reviewed</button>
            </form>
        @endif
    </div>

    <div class="mw-stats">
        <div class="mw-stat"><div class="num" style="color:#047857;">{{ $review['adjusted'] }}</div><div class="lbl">Adjusted</div></div>
        <div class="mw-stat"><div class="num">{{ $review['unchanged'] }}</div><div class="lbl">Unchanged</div></div>
        <div class="mw-stat"><div class="num" style="color:#b45309;">{{ $review['review'] }}</div><div class="lbl">Review Required</div></div>
        <div class="mw-stat"><div class="num">K {{ number_format($review['additional_cost'], 2) }}</div><div class="lbl">Additional Gross Cost</div></div>
    </div>

    @if($review['review'] > 0)
        <div class="mw-review-list">
            <strong>Requires review:</strong>
            @foreach($review['review_items'] as $reviewItem)
                <a onclick="toggleMinimumWage({{ $reviewItem->id }}, true)">{{ $reviewItem->employee->employee_number ?? '' }} {{ $reviewItem->employee->full_name ?? '' }}</a>@if(!$loop->last), @endif
            @endforeach
        </div>
    @endif

    @if($review['requires_acknowledgement'] && !$review['acknowledged'])
        <div class="mw-muted" style="margin-top:8px;">Click an employee's status badge to see the calculation. This payroll cannot be approved until the adjustments are marked as reviewed.</div>
    @endif
</div>

<script>
    function toggleMinimumWage(itemId, forceOpen) {
        const row = document.getElementById('mw-detail-' + itemId);
        if (!row) return;
        const open = forceOpen || row.style.display === 'none';
        row.style.display = open ? '' : 'none';
        const chevron = document.getElementById('mw-chevron-' + itemId);
        if (chevron) chevron.className = open ? 'fas fa-chevron-up' : 'fas fa-chevron-down';
        if (forceOpen) row.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
</script>
