@extends('layouts.app')

@section('header')
    <div class="flex items-center justify-between">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Fortnights
        </h2>
        <div class="text-sm text-gray-500">
            Management / Fortnights
        </div>
    </div>
@endsection

@section('content')
<style>
    .fn-header {
        background: linear-gradient(135deg, #1a1f36 0%, #2d3555 100%);
        border-radius: 10px;
        padding: 20px 24px;
        color: white;
        margin-bottom: 24px;
    }
    .fn-header .header-title { font-size: 20px; font-weight: 700; letter-spacing: 0.5px; }
    .fn-header .header-subtitle { font-size: 14px; color: #a0aec0; }

    .fn-card {
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        overflow: hidden;
    }
    .fn-card .card-title {
        font-size: 14px;
        font-weight: 700;
        color: #1a1f36;
        padding: 14px 18px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .fn-card .card-body { padding: 18px; }

    .form-label { display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px; }
    .form-input {
        width: 100%;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        padding: 8px 10px;
        font-size: 14px;
    }
    .form-input:focus { outline: none; border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.15); }
    .form-help { font-size: 11px; color: #94a3b8; margin-top: 4px; }

    .btn-add {
        background: #4f46e5;
        color: white;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 14px;
        border: none;
        cursor: pointer;
        width: 100%;
    }
    .btn-add:hover { background: #4338ca; }
    .btn-action {
        padding: 4px 10px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 500;
        border: none;
        cursor: pointer;
    }
    .btn-action.delete { background: #fee2e2; color: #991b1b; }
    .btn-action.delete:hover { background: #fecaca; }
    .btn-action:disabled { opacity: 0.5; cursor: not-allowed; }

    .year-select { border: 1px solid #d1d5db; border-radius: 6px; padding: 4px 28px 4px 10px; font-size: 13px; }

    .table-fn { font-size: 13px; width: 100%; }
    .table-fn thead th {
        background: #f1f5f9;
        color: #475569;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 600;
        padding: 9px 12px;
        border-bottom: 2px solid #e2e8f0;
        white-space: nowrap;
        text-align: left;
    }
    .table-fn tbody td { padding: 8px 12px; border-bottom: 1px solid #f1f5f9; }
    .table-fn tbody tr:hover { background: #f8fafc; }
    .table-fn tr.is-current td { background: #eef2ff; }
    .table-fn .fn-number { font-weight: 700; color: #0f172a; font-family: ui-monospace, monospace; }

    .badge { font-size: 10px; font-weight: 600; padding: 2px 8px; border-radius: 10px; display: inline-block; }
    .badge.current { background: #e0e7ff; color: #3730a3; }
    .badge.used { background: #dcfce7; color: #166534; }
    .badge.unused { background: #f1f5f9; color: #64748b; }

    .alert-custom { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; }
    .alert-custom.alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
    .alert-custom.alert-danger { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
    .alert-custom.alert-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }

    .info-box { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; border-radius: 8px; padding: 10px 12px; font-size: 12px; line-height: 1.5; }

    .preview-wrap { max-height: 320px; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 8px; }
    .preview-wrap .table-fn thead th { position: sticky; top: 0; }
</style>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="fn-header">
            <div class="header-title">
                <i class="fas fa-calendar-week text-indigo-300 mr-2"></i> Fortnights
            </div>
            <div class="header-subtitle mt-1">
                Generate the pay fortnights used by Timesheets, Payroll and Reports. Current fortnight: <strong class="text-white">FN{{ $currentFortnight }}</strong>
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

            {{-- Generator --}}
            <div class="fn-card lg:col-span-1 self-start">
                <div class="card-title"><span><i class="fas fa-magic text-indigo-500 mr-1"></i> Generate Fortnights</span></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('fortnights.store') }}" id="fn-generator">
                        @csrf
                        <div class="mb-4">
                            <label class="form-label" for="fn-year">Pay Year</label>
                            <input type="number" name="year" id="fn-year" class="form-input" min="2000" max="2099" value="{{ $genYear }}" required>
                            <div class="form-help">Fortnight numbers will be <span id="fn-prefix">{{ substr($genYear, -2) }}</span>01, <span class="fn-prefix-2">{{ substr($genYear, -2) }}</span>02, …</div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="fn-start">First Day of FN01</label>
                            <input type="date" name="start_date" id="fn-start" class="form-input" value="{{ $genStart->toDateString() }}" required>
                            <div class="form-help">Defaults to the day after the previous year's last fortnight.</div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="fn-count">Number of Fortnights</label>
                            <select name="count" id="fn-count" class="form-input">
                                <option value="26" @selected($genCount == 26)>26 (standard year)</option>
                                <option value="27" @selected($genCount == 27)>27 (long year)</option>
                            </select>
                            <div class="form-help">26 fortnights = 364 days, so about every 11 years a 27th is needed to stay aligned.</div>
                        </div>

                        <div id="fn-existing-warning" class="alert-custom alert-warning" style="{{ $genExisting ? '' : 'display:none' }}">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            <span id="fn-existing-count">{{ $genExisting }}</span> fortnights already exist for this year and will be replaced. Fortnights with payroll or attendance records can't change dates.
                        </div>

                        <div class="mb-4">
                            <div class="form-label">Preview</div>
                            <div class="preview-wrap">
                                <table class="table-fn">
                                    <thead><tr><th>FN</th><th>Start</th><th>End</th></tr></thead>
                                    <tbody id="fn-preview"></tbody>
                                </table>
                            </div>
                        </div>

                        <button type="submit" class="btn-add"><i class="fas fa-cogs mr-1"></i> Generate</button>
                    </form>

                    <div class="info-box mt-4">
                        <strong>How fortnight numbers work:</strong> <code>YYNN</code>, where YY is the pay year and NN the fortnight in that year (e.g. <code>2701</code> = first fortnight of 2027). Each fortnight is 14 days. Existing payroll and attendance records keep their stored fortnight number.
                    </div>
                </div>
            </div>

            {{-- Generated list --}}
            <div class="fn-card lg:col-span-2">
                <div class="card-title">
                    <span><i class="fas fa-list text-indigo-500 mr-1"></i> Fortnights for {{ $year }}</span>
                    <div class="flex items-center gap-2">
                        @if($years->isNotEmpty())
                            <form method="GET" action="{{ route('fortnights.index') }}">
                                <select name="year" class="year-select" onchange="this.form.submit()">
                                    @foreach($years as $y)
                                        <option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @endif
                        @if($fortnights->isNotEmpty())
                            <form method="POST" action="{{ route('fortnights.destroy-year', $year) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-action delete"
                                    @disabled($used->isNotEmpty())
                                    title="{{ $used->isNotEmpty() ? 'Some fortnights in this year have payroll or attendance records' : 'Delete all fortnights for '.$year }}"
                                    onclick="return confirm('Delete all fortnights for {{ $year }}?')">
                                    <i class="fas fa-trash"></i> Delete {{ $year }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-fn">
                        <thead>
                            <tr>
                                <th>Fortnight</th>
                                <th>Start</th>
                                <th>End</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($fortnights as $fn)
                                @php $isCurrent = $fn->fortnight_number === $currentFortnight; @endphp
                                <tr class="{{ $isCurrent ? 'is-current' : '' }}">
                                    <td class="fn-number">FN{{ $fn->fortnight_number }}</td>
                                    <td>{{ $fn->start_date->format('D d/m/Y') }}</td>
                                    <td>{{ $fn->end_date->format('D d/m/Y') }}</td>
                                    <td>
                                        @if($isCurrent)<span class="badge current">Current</span>@endif
                                        @if($used->has($fn->fortnight_number))
                                            <span class="badge used" title="Has payroll or attendance records; dates are locked">In use</span>
                                        @else
                                            <span class="badge unused">Unused</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-gray-500" style="padding: 40px;">
                                        <i class="fas fa-calendar-week text-3xl text-gray-300 mb-2 block"></i>
                                        No fortnights generated for {{ $year }} yet. Use the generator to create them.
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

<script>
(function () {
    const yearInput = document.getElementById('fn-year');
    const startInput = document.getElementById('fn-start');
    const countInput = document.getElementById('fn-count');
    const preview = document.getElementById('fn-preview');
    const warning = document.getElementById('fn-existing-warning');
    const existingCount = document.getElementById('fn-existing-count');
    const suggestUrl = @json(route('fortnights.suggest'));
    const days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

    const pad = n => String(n).padStart(2, '0');
    // Parse/format as local dates so the preview never shifts by a timezone day.
    const parse = s => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
    const fmt = d => `${days[d.getDay()]} ${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()}`;

    function render() {
        const yy = pad(Number(yearInput.value) % 100);
        document.querySelectorAll('#fn-prefix, .fn-prefix-2').forEach(el => el.textContent = yy);
        preview.innerHTML = '';
        if (!startInput.value || !yearInput.value) return;

        const start = parse(startInput.value);
        const count = Number(countInput.value);
        for (let i = 0; i < count; i++) {
            const s = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i * 14);
            const e = new Date(s.getFullYear(), s.getMonth(), s.getDate() + 13);
            const tr = document.createElement('tr');
            tr.innerHTML = `<td class="fn-number">${yy}${pad(i + 1)}</td><td>${fmt(s)}</td><td>${fmt(e)}</td>`;
            preview.appendChild(tr);
        }
    }

    yearInput.addEventListener('change', async () => {
        const year = Number(yearInput.value);
        if (year < 2000 || year > 2099) return render();
        try {
            const res = await fetch(`${suggestUrl}?year=${year}`, { headers: { 'Accept': 'application/json' } });
            if (res.ok) {
                const data = await res.json();
                startInput.value = data.start_date;
                countInput.value = String(data.count);
                existingCount.textContent = data.existing;
                warning.style.display = data.existing ? '' : 'none';
            }
        } catch (e) { /* keep current values */ }
        render();
    });
    startInput.addEventListener('change', render);
    countInput.addEventListener('change', render);
    render();
})();
</script>
@endsection
