<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 30px 28px 46px; }
        body { color: #172a2a; font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        .brand { color: #087f75; font-size: 17px; font-weight: bold; margin-bottom: 16px; }
        h1 { color: #123b39; font-size: 19px; margin: 0 0 5px; }
        .meta { color: #526565; line-height: 1.6; margin-bottom: 15px; }
        .summary { border-collapse: separate; border-spacing: 7px 0; margin: 0 -7px 16px; width: 100%; }
        .summary td { border: 1px solid #cbd9d7; padding: 7px; vertical-align: top; width: 25%; }
        .summary-label { color: #526565; display: block; font-size: 8px; text-transform: uppercase; }
        .summary-value { color: #087f75; display: block; font-size: 13px; font-weight: bold; margin-top: 4px; }
        table.records { border-collapse: collapse; width: 100%; }
        .records th { background: #123b39; color: #fff; text-align: left; }
        .records th, .records td { border: 1px solid #cbd9d7; padding: 5px; vertical-align: top; }
        .records thead { display: table-header-group; }
        .records tr { page-break-inside: avoid; }
        footer { bottom: -27px; color: #526565; font-size: 8px; left: 0; position: fixed; right: 0; text-align: center; }
        footer:after { content: "Page " counter(page) " of " counter(pages); }
    </style>
</head>
<body>
    <div class="brand">ZyrTradeHub</div>
    <h1>{{ $title }}</h1>
    <div class="meta">
        <strong>{{ $business_name }}</strong><br>
        Reporting period: {{ $from }} to {{ $to }}<br>
        Generated: {{ $generated_at }} (Asia/Manila)
    </div>
    <table class="summary" role="presentation">
        <tr>
            @foreach($summary as $label => $value)
                <td><span class="summary-label">{{ ucwords(str_replace('_', ' ', $label)) }}</span><span class="summary-value">{{ $value }}</span></td>
                @if($loop->iteration % 4 === 0 && !$loop->last)
                    </tr><tr>
                @endif
            @endforeach
        </tr>
    </table>
    <table class="records">
        <thead><tr>@foreach($columns as $column)<th>{{ ucwords(str_replace('_', ' ', $column)) }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach($rows as $row)
                <tr>@foreach($columns as $column)<td>{{ $row[$column] ?? '' }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table>
    <footer></footer>
</body>
</html>