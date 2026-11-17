<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Generalized Fleet Report</title>
    <style>
        @page { margin: 24px 28px; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #1e293b; font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        .header { border-bottom: 3px solid #173b67; padding-bottom: 10px; margin-bottom: 12px; }
        .header h1 { color: #173b67; font-size: 20px; margin: 0 0 3px; }
        .header p { color: #64748b; margin: 0; }
        .meta { float: right; text-align: right; }
        .clear { clear: both; }
        .cards, .columns { width: 100%; border-collapse: separate; border-spacing: 7px; margin-left: -7px; }
        .card { width: 25%; border: 1px solid #dbe3ee; border-radius: 6px; padding: 10px; vertical-align: top; }
        .label { color: #64748b; font-size: 7px; font-weight: bold; letter-spacing: .5px; text-transform: uppercase; }
        .value { color: #173b67; font-size: 17px; font-weight: bold; margin: 4px 0 2px; }
        .muted { color: #64748b; font-size: 7.5px; }
        .panel { border: 1px solid #dbe3ee; border-radius: 6px; padding: 10px; vertical-align: top; }
        .panel h2 { color: #173b67; font-size: 11px; margin: 0 0 9px; }
        .bar-row { margin: 7px 0; }
        .bar-label { display: inline-block; width: 33%; white-space: nowrap; overflow: hidden; }
        .bar-track { display: inline-block; width: 55%; height: 7px; background: #e8eef6; vertical-align: middle; }
        .bar-fill { height: 7px; background: #2772c9; }
        .bar-count { display: inline-block; width: 8%; text-align: right; font-weight: bold; }
        .compliance { width: 100%; border-collapse: collapse; margin-top: 4px; }
        .compliance th, .compliance td { border: 1px solid #dbe3ee; padding: 6px; text-align: left; }
        .compliance th { background: #173b67; color: white; font-size: 7px; text-transform: uppercase; }
        .trend { width: 100%; border-collapse: collapse; }
        .trend th, .trend td { border-bottom: 1px solid #e5e7eb; padding: 5px 7px; text-align: right; }
        .trend th:first-child, .trend td:first-child { text-align: left; }
        .trend th { background: #eff4fa; color: #173b67; }
        .footer { color: #94a3b8; font-size: 7px; margin-top: 8px; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="meta">Reporting period: <strong>{{ $overview['periodLabel'] }}</strong><br>Generated: {{ $overview['generatedAt']->format('M d, Y h:i A') }}</div>
        <h1>i-Monitor Generalized Fleet Report</h1>
        <p>Municipality of Carmen — consolidated vehicle operations overview</p>
        <div class="clear"></div>
    </div>

    <table class="cards"><tr>
        <td class="card"><div class="label">Total fleet</div><div class="value">{{ number_format($overview['fleet']['total']) }}</div><div class="muted">{{ $overview['fleet']['serviceable'] }} serviceable / {{ $overview['fleet']['unserviceable'] }} unserviceable</div></td>
        <td class="card"><div class="label">Maintenance cost</div><div class="value">PHP {{ number_format($overview['maintenance']['cost'], 2) }}</div><div class="muted">{{ $overview['maintenance']['total'] }} records / {{ $overview['maintenance']['unpaid'] }} unpaid</div></td>
        <td class="card"><div class="label">Fuel consumed</div><div class="value">{{ number_format($overview['fuel']['liters'], 2) }} L</div><div class="muted">PHP {{ number_format($overview['fuel']['cost'], 2) }} recorded expense</div></td>
        <td class="card"><div class="label">Compliance attention</div><div class="value">{{ array_sum($overview['compliance']) }}</div><div class="muted">Expired or due within one month</div></td>
    </tr></table>

    <table class="columns"><tr>
        <td class="panel" style="width:50%">
            <h2>Fleet by vehicle type</h2>
            @foreach($overview['vehicleTypes'] as $label => $item)
                <div class="bar-row"><span class="bar-label">{{ $label }}</span><span class="bar-track"><span class="bar-fill" style="display:block;width:{{ $item['percent'] }}%"></span></span><span class="bar-count">{{ $item['count'] }}</span></div>
            @endforeach
        </td>
        <td class="panel" style="width:50%">
            <h2>Top assigned offices / departments</h2>
            @forelse($overview['departments'] as $label => $item)
                <div class="bar-row"><span class="bar-label">{{ \Illuminate\Support\Str::limit($label, 30) }}</span><span class="bar-track"><span class="bar-fill" style="display:block;width:{{ $item['percent'] }}%"></span></span><span class="bar-count">{{ $item['count'] }}</span></div>
            @empty
                <p class="muted">No assigned vehicle data.</p>
            @endforelse
        </td>
    </tr></table>

    <table class="columns"><tr>
        <td class="panel" style="width:44%">
            <h2>Registration and insurance compliance</h2>
            <table class="compliance">
                <thead><tr><th>Document</th><th>Expired</th><th>Due within 1 month</th></tr></thead>
                <tbody>
                    <tr><td>Vehicle registration</td><td>{{ $overview['compliance']['registrationExpired'] }}</td><td>{{ $overview['compliance']['registrationDueSoon'] }}</td></tr>
                    <tr><td>Vehicle insurance</td><td>{{ $overview['compliance']['insuranceExpired'] }}</td><td>{{ $overview['compliance']['insuranceDueSoon'] }}</td></tr>
                </tbody>
            </table>
        </td>
        <td class="panel" style="width:56%">
            <h2>Six-month operating cost trend</h2>
            <table class="trend">
                <thead><tr><th>Month</th><th>Maintenance</th><th>Fuel</th><th>Total</th></tr></thead>
                <tbody>
                    @foreach($overview['monthlyTrend'] as $month)
                        <tr><td>{{ $month['label'] }}</td><td>PHP {{ number_format($month['maintenance'], 2) }}</td><td>PHP {{ number_format($month['fuel'], 2) }}</td><td>PHP {{ number_format($month['maintenance'] + $month['fuel'], 2) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </td>
    </tr></table>

    <div class="footer">This report was generated by i-Monitor for administrative use.</div>
</body>
</html>
