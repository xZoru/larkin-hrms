@extends('layouts.app')

@section('content')
@php
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $firstName = \Illuminate\Support\Str::of(auth()->user()->name)->before(' ');
    $initial = fn ($name) => strtoupper(mb_substr(trim((string) $name), 0, 1)) ?: '?';
@endphp

<style>
    .dash { --ink:#0f172a; --muted:#64748b; --faint:#94a3b8; --line:#e8ebf1; --soft:#f6f7fb; --accent:#4f46e5; --accent-soft:#eef2ff; color:var(--ink); }
    .dash * { box-sizing:border-box; }
    .dash a { text-decoration:none; }

    /* Hero */
    .dash-hero { display:flex; flex-wrap:wrap; align-items:stretch; justify-content:space-between; gap:20px; margin-bottom:24px; }
    .dash-hello .eyebrow { font-size:12px; font-weight:600; color:var(--muted); letter-spacing:.02em; }
    .dash-hello h1 { font-size:28px; font-weight:700; letter-spacing:-.02em; margin:4px 0 6px; color:var(--ink); }
    .dash-hello p { font-size:14px; color:var(--muted); margin:0; }
    .dash-scope { display:inline-flex; align-items:center; gap:6px; margin-top:12px; font-size:12px; font-weight:600; color:var(--accent); background:var(--accent-soft); padding:5px 10px; border-radius:999px; }

    /* Quick actions */
    .quick { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:24px; }
    .quick a { display:inline-flex; align-items:center; gap:8px; background:#fff; border:1px solid var(--line); color:var(--ink); font-size:13px; font-weight:600; padding:9px 14px; border-radius:10px; transition:all .15s; }
    .quick a i { color:var(--accent); }
    .quick a:hover { border-color:#c7d2fe; background:var(--accent-soft); color:var(--accent); }

    /* Cards */
    .panel-grid { display:grid; grid-template-columns:minmax(0,2fr) minmax(300px,1fr); gap:20px; margin-bottom:20px; align-items:start; }
    .panel-grid.even { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .panel { background:#fff; border:1px solid var(--line); border-radius:16px; overflow:hidden; min-width:0; }
    .panel-head { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:16px 20px; }
    .panel-title { font-size:15px; font-weight:700; display:flex; align-items:center; gap:10px; }
    .panel-title .count { font-size:11px; font-weight:700; color:var(--muted); background:var(--soft); border-radius:999px; padding:2px 8px; }
    .panel-link { font-size:12px; font-weight:600; color:var(--accent); }
    .panel-link:hover { text-decoration:underline; }
    .panel-body { padding:0 20px 16px; }

    .btn-ghost { border:1px solid var(--line); background:#fff; color:var(--ink); padding:7px 12px; border-radius:8px; font-size:12px; font-weight:600; cursor:pointer; }
    .btn-ghost:hover { background:var(--soft); }

    /* Expiry tracker */
    .tools { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:0 20px 14px; }
    .seg { display:inline-flex; background:var(--soft); padding:3px; border-radius:10px; gap:2px; }
    .seg button { border:0; background:transparent; color:var(--muted); font-size:12px; font-weight:600; padding:6px 12px; border-radius:8px; cursor:pointer; }
    .seg button.active { background:#fff; color:var(--ink); box-shadow:0 1px 2px rgba(15,23,42,.08); }
    .search { position:relative; width:min(260px,50%); }
    .search i { position:absolute; left:11px; top:50%; transform:translateY(-50%); color:var(--faint); font-size:12px; }
    .search input { width:100%; border:1px solid var(--line); border-radius:10px; padding:8px 10px 8px 31px; font-size:12px; background:#fff; }
    .search input:focus, .search input:focus-visible { outline:none; border-color:#a5b4fc; box-shadow:0 0 0 3px rgba(99,102,241,.15); }

    .dtable-wrap { overflow-x:auto; }
    .dtable { width:100%; border-collapse:collapse; font-size:13px; white-space:nowrap; }
    .dtable th { text-align:left; font-size:11px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; padding:10px 20px; background:var(--soft); border-top:1px solid var(--line); border-bottom:1px solid var(--line); }
    .dtable td { padding:12px 20px; border-bottom:1px solid #f1f3f7; color:#334155; }
    .dtable tbody tr:last-child td { border-bottom:0; }
    .dtable tbody tr:hover td { background:#fafbfe; }

    .person { display:flex; align-items:center; gap:10px; min-width:0; }
    .avatar { width:34px; height:34px; border-radius:50%; object-fit:cover; flex-shrink:0; display:grid; place-items:center; background:var(--accent-soft); color:var(--accent); font-weight:700; font-size:13px; }
    .avatar.pink { background:#fdf2f8; color:#db2777; }
    .person-name { font-weight:600; color:var(--ink); display:block; overflow:hidden; text-overflow:ellipsis; }
    a.person-name:hover { color:var(--accent); }
    .person-sub { font-size:12px; color:var(--muted); display:block; overflow:hidden; text-overflow:ellipsis; }

    .pill { display:inline-flex; align-items:center; gap:5px; font-size:11px; font-weight:600; padding:3px 9px; border-radius:999px; }
    .pill.gray { background:#f1f5f9; color:#475569; }
    .pill.red { background:#fef2f2; color:#b91c1c; }
    .pill.amber { background:#fffbeb; color:#b45309; }
    .pill.indigo { background:var(--accent-soft); color:var(--accent); }
    .pill .dot { width:6px; height:6px; border-radius:50%; background:currentColor; }

    .row-actions { display:flex; gap:14px; }
    .row-actions a { font-size:12px; font-weight:600; color:var(--accent); }
    .row-actions a:hover { text-decoration:underline; }
    .row-actions a[aria-disabled=true] { color:var(--faint); pointer-events:none; }

    /* Lists */
    .list { list-style:none; margin:0; padding:0; }
    .list li { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:11px 0; border-bottom:1px solid #f1f3f7; }
    .list li:last-child { border-bottom:0; }
    .list .when { font-size:12px; color:var(--muted); text-align:right; flex-shrink:0; }
    .list .when strong { display:block; color:var(--ink); font-size:12px; font-weight:600; }

    .group-label { font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; padding:12px 0 2px; }
    .today-box { background:linear-gradient(135deg,#fdf2f8,#fff7ed); border:1px solid #fbe3ef; border-radius:12px; padding:12px 14px; margin-bottom:6px; }
    .today-box .group-label { color:#be185d; padding-top:0; }
    .wish { font-size:12px; font-weight:600; color:#db2777; border:1px solid #fbcfe8; background:#fff; padding:5px 10px; border-radius:8px; }
    .wish:hover { background:#fdf2f8; }
    .wish[aria-disabled=true] { opacity:.5; pointer-events:none; }

    .empty { text-align:center; padding:28px 16px; color:var(--muted); font-size:13px; }
    .empty i { display:block; font-size:22px; color:#cbd5e1; margin-bottom:8px; }
    .scroll { max-height:340px; overflow-y:auto; }
    .hidden { display:none !important; }

    @media (max-width:1100px) { .panel-grid, .panel-grid.even { grid-template-columns:1fr; } }
    @media (max-width:640px) { .tools { flex-direction:column; align-items:stretch; } .search { width:100%; } .dash-hello h1 { font-size:22px; } }
</style>

<div class="dash py-2">

    {{-- ===== Hero ===== --}}
    <div class="dash-hero">
        <div class="dash-hello">
            <div class="eyebrow">{{ now()->format('l, j F Y') }}</div>
            <h1>{{ $greeting }}, {{ $firstName }}</h1>
            <p>Here's what needs your attention today.</p>
            <span class="dash-scope"><i class="fas fa-building"></i> {{ $dashboardCompanyLabel }}</span>
        </div>

    </div>

    {{-- ===== Quick actions ===== --}}
    <div class="quick">
        @can('view-attendance')
            <a href="{{ route('attendance.index') }}"><i class="fas fa-clipboard-list"></i> Timesheet entry</a>
        @endcan
        @can('view-payroll')
            <a href="{{ route('payroll.create') }}"><i class="fas fa-file-invoice-dollar"></i> Create payroll</a>
        @endcan
        @can('view-leave')
            <a href="{{ route('leave.create') }}"><i class="fas fa-calendar-plus"></i> New leave request</a>
        @endcan
        @can('view-employees')
            <a href="{{ route('employees.create') }}"><i class="fas fa-user-plus"></i> Add employee</a>
        @endcan
    </div>

    {{-- ===== Expiry tracker + birthdays ===== --}}
    <div class="panel-grid">
        <section class="panel">
            <div class="panel-head">
                <div class="panel-title">
                    Visa &amp; passport expiries
                    <span class="count">{{ $expiringDocs->count() }}</span>
                </div>
                <button type="button" class="btn-ghost" id="export-expiries" @disabled($expiringDocs->isEmpty())>
                    <i class="fas fa-download"></i> Export CSV
                </button>
            </div>

            @if($expiringDocs->isNotEmpty())
                <div class="tools">
                    <div class="seg" role="tablist">
                        <button type="button" class="active" data-filter="all">All</button>
                        <button type="button" data-filter="Visa">Visas</button>
                        <button type="button" data-filter="Passport">Passports</button>
                    </div>
                    <div class="search">
                        <i class="fas fa-search"></i>
                        <input id="expiry-search" type="search" placeholder="Search employee or company" aria-label="Search expiries">
                    </div>
                </div>
            @endif

            <div class="dtable-wrap">
                <table class="dtable">
                    <thead>
                        <tr><th>Employee</th><th>Company</th><th>Document</th><th>Expires</th><th>Remaining</th><th></th></tr>
                    </thead>
                    <tbody id="expiry-rows">
                        @forelse($expiringDocs as $doc)
                            @php $employee = $doc->employee; @endphp
                            <tr data-type="{{ $doc->document }}" data-search="{{ strtolower($employee->full_name.' '.$employee->employee_number.' '.($employee->company->name ?? '').' '.$doc->document) }}">
                                <td>
                                    <div class="person">
                                        @if($employee->photo_url)
                                            <img src="{{ $employee->photo_url }}" class="avatar" alt="">
                                        @else
                                            <span class="avatar">{{ $initial($employee->full_name) }}</span>
                                        @endif
                                        <div style="min-width:0">
                                            <a class="person-name" href="{{ route('employees.show', $employee->id) }}">{{ $employee->full_name }}</a>
                                            <span class="person-sub emp-no">{{ $employee->employee_number }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $employee->company->name ?? '—' }}</td>
                                <td><span class="pill gray">{{ $doc->document }}</span></td>
                                <td>{{ $doc->expiry_date->format('d M Y') }}</td>
                                <td>
                                    <span class="pill {{ $doc->days < 30 ? 'red' : 'amber' }}"><span class="dot"></span>{{ $doc->days === 0 ? 'Today' : $doc->days.' days' }}</span>
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <a href="mailto:{{ $employee->email }}?subject={{ rawurlencode($doc->document.' expiry reminder') }}" @if(!$employee->email) aria-disabled="true" onclick="return false" title="No email on file" @endif>Remind</a>
                                        <a href="{{ route('employees.show', $employee->id) }}">Profile</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="empty"><i class="fas fa-circle-check"></i>No visa or passport expiries in the next 60 days.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div id="expiry-no-match" class="empty hidden">No matching documents.</div>
        </section>

        <section class="panel">
            <div class="panel-head">
                <div class="panel-title">Expatriate birthdays</div>
            </div>
            <div class="panel-body scroll">
                @if($todaysBirthdays->isNotEmpty())
                    <div class="today-box">
                        <div class="group-label"><i class="fas fa-cake-candles"></i> Today</div>
                        <ul class="list">
                            @foreach($todaysBirthdays as $employee)
                                <li>
                                    <div class="person">
                                        <span class="avatar pink">{{ $initial($employee->full_name) }}</span>
                                        <div style="min-width:0">
                                            <span class="person-name">{{ $employee->full_name }}</span>
                                            <span class="person-sub">{{ $employee->company->name ?? '' }}</span>
                                        </div>
                                    </div>
                                    <a class="wish" href="mailto:{{ $employee->email }}?subject={{ rawurlencode('Happy Birthday!') }}" @if(!$employee->email) aria-disabled="true" onclick="return false" @endif>Send wish</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @forelse($upcomingBirthdays as $date => $group)
                    @php $d = \Carbon\Carbon::parse($date); @endphp
                    <div class="group-label">{{ $d->isTomorrow() ? 'Tomorrow' : $d->format('l, d M') }}</div>
                    <ul class="list">
                        @foreach($group as $employee)
                            <li>
                                <div class="person">
                                    <span class="avatar">{{ $initial($employee->full_name) }}</span>
                                    <div style="min-width:0">
                                        <span class="person-name">{{ $employee->full_name }}</span>
                                        <span class="person-sub">{{ $employee->company->name ?? '' }} &middot; {{ $employee->position_name ?? 'Expatriate' }}</span>
                                    </div>
                                </div>
                                <span class="pill gray">{{ $employee->country_code ?? $employee->nationality ?? 'EXP' }}</span>
                            </li>
                        @endforeach
                    </ul>
                @empty
                    @if($todaysBirthdays->isEmpty())
                        <div class="empty"><i class="fas fa-cake-candles"></i>No upcoming birthdays.</div>
                    @endif
                @endforelse
            </div>
        </section>
    </div>

    {{-- ===== Leave ===== --}}
    <div class="panel-grid even">
        <section class="panel">
            <div class="panel-head">
                <div class="panel-title">Pending leave <span class="count">{{ $pendingLeaveCount }}</span></div>
                @can('view-leave')
                    <a class="panel-link" href="{{ route('leave.index') }}">View all</a>
                @endcan
            </div>
            <div class="panel-body">
                <ul class="list">
                    @forelse($recentLeaveRequests as $leave)
                        <li>
                            <div class="person">
                                <span class="avatar">{{ $initial($leave->employee->full_name ?? '') }}</span>
                                <div style="min-width:0">
                                    <span class="person-name">{{ $leave->employee->full_name ?? 'N/A' }}</span>
                                    <span class="person-sub">{{ $leave->employee->company->name ?? 'Company unavailable' }} &middot; {{ $leave->leave_type ?: 'Type not recorded' }}</span>
                                </div>
                            </div>
                            <div class="when">
                                <strong>{{ $leave->start_date?->format('d M') }} &ndash; {{ $leave->end_date?->format('d M Y') }}</strong>
                                <span class="pill amber" style="margin-top:4px"><span class="dot"></span>Pending</span>
                            </div>
                        </li>
                    @empty
                        <li style="display:block"><div class="empty"><i class="fas fa-inbox"></i>No pending leave requests.</div></li>
                    @endforelse
                </ul>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head">
                <div class="panel-title">Expatriates on leave <span class="count">{{ $expatriatesOnLeave->count() }}</span></div>
            </div>
            <div class="panel-body">
                <ul class="list">
                    @forelse($expatriatesOnLeave as $leave)
                        @php $back = $leave->end_date?->copy()->addDay(); @endphp
                        <li>
                            <div class="person">
                                <span class="avatar">{{ $initial($leave->employee->full_name ?? '') }}</span>
                                <div style="min-width:0">
                                    <span class="person-name">{{ $leave->employee->full_name ?? 'N/A' }}</span>
                                    <span class="person-sub">{{ $leave->employee->company->name ?? 'Company unavailable' }} &middot; {{ $leave->leave_type ?: 'Type not recorded' }}</span>
                                </div>
                            </div>
                            <div class="when">
                                <strong>{{ $leave->start_date?->format('d M') }} &ndash; {{ $leave->end_date?->format('d M Y') }}</strong>
                                @if($back)<span class="pill indigo" style="margin-top:4px">Back {{ $back->isTomorrow() ? 'tomorrow' : $back->format('d M') }}</span>@endif
                            </div>
                        </li>
                    @empty
                        <li style="display:block"><div class="empty"><i class="fas fa-plane"></i>No expatriates on leave today.</div></li>
                    @endforelse
                </ul>
            </div>
        </section>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const rows = [...document.querySelectorAll('#expiry-rows tr[data-type]')];
    const tabs = [...document.querySelectorAll('.seg button')];
    const search = document.getElementById('expiry-search');
    const noMatch = document.getElementById('expiry-no-match');
    const exportBtn = document.getElementById('export-expiries');
    let filter = 'all';

    function apply() {
        const q = (search?.value || '').toLowerCase();
        let shown = 0;
        rows.forEach(r => {
            const ok = (filter === 'all' || r.dataset.type === filter) && r.dataset.search.includes(q);
            r.classList.toggle('hidden', !ok);
            if (ok) shown++;
        });
        noMatch.classList.toggle('hidden', shown > 0 || rows.length === 0);
    }

    tabs.forEach(t => t.addEventListener('click', () => {
        tabs.forEach(x => x.classList.remove('active'));
        t.classList.add('active');
        filter = t.dataset.filter;
        apply();
    }));
    search?.addEventListener('input', apply);

    exportBtn?.addEventListener('click', () => {
        const visible = rows.filter(r => !r.classList.contains('hidden'));
        const csv = [
            ['Employee', 'Employee No.', 'Company', 'Document', 'Expiry Date', 'Days Remaining'],
            ...visible.map(r => [
                r.querySelector('.person-name').textContent.trim(),
                r.querySelector('.emp-no').textContent.trim(),
                r.cells[1].textContent.trim(),
                r.dataset.type,
                r.cells[3].textContent.trim(),
                r.cells[4].textContent.trim(),
            ]),
        ].map(row => row.map(v => '"' + String(v).replaceAll('"', '""') + '"').join(',')).join('\r\n');
        const a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
        a.download = 'visa-passport-expiries.csv';
        a.click();
        URL.revokeObjectURL(a.href);
    });
});
</script>
@endsection
