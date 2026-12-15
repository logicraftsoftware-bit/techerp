<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 24pt; }
        body { font: 8pt "DejaVu Sans", sans-serif; color: #152944; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { padding: 4pt; text-align: left; vertical-align: top; overflow-wrap: break-word; border: 1px solid #dce4ed; }
        th { background: #15365c; color: white; }
        tr:nth-child(even) { background: #f2f6fa; }
    </style>
</head>
<body>
<h1>{{ $title }}</h1>
<table>
    <thead><tr>@foreach($headers as $header)<th>{{ $header }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse($rows as $row)
        <tr>@foreach($row as $value)<td>{{ $value }}</td>@endforeach</tr>
    @empty
        <tr><td colspan="{{ count($headers) }}">No matching records.</td></tr>
    @endforelse
    </tbody>
</table>
</body>
</html>
