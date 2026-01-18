<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $filename ?? 'Crochet Inventory - ' . now()->format('F j, Y') }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background: white;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #9333ea;
            padding-bottom: 20px;
        }
        .header h1 {
            color: #9333ea;
            font-size: 28px;
            margin-bottom: 10px;
        }
        .stats {
            display: flex;
            justify-content: space-around;
            margin-bottom: 30px;
            padding: 20px;
            background: #f3f4f6;
            border-radius: 8px;
        }
        .stat-item {
            text-align: center;
        }
        .stat-item .label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
        }
        .stat-item .value {
            font-size: 24px;
            font-weight: bold;
            color: #9333ea;
            margin-top: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th {
            background: #9333ea;
            color: white;
            padding: 12px;
            text-align: left;
            font-size: 12px;
            text-transform: uppercase;
        }
        td {
            padding: 10px 12px;
            border-bottom: 1px solid #e5e7eb;
        }
        tr:hover {
            background: #f9fafb;
        }
        .text-right {
            text-align: right;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            color: #666;
            font-size: 12px;
            border-top: 1px solid #e5e7eb;
            padding-top: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>CROCHET Inventory System</h1>
        <p>Inventory Report - {{ now()->format('l, F j, Y g:i A') }}</p>
        @if(isset($filename))
            <p style="font-size: 10px; color: #666; margin-top: 5px;">Filename: {{ $filename }}</p>
        @endif
    </div>

    <div class="stats">
        <div class="stat-item">
            <div class="label">Crochet Works</div>
            <div class="value">{{ $stats['works'] }}</div>
        </div>
        <div class="stat-item">
            <div class="label">Collections</div>
            <div class="value">{{ $stats['collections'] }}</div>
        </div>
        <div class="stat-item">
            <div class="label">Total Stock</div>
            <div class="value">{{ $stats['stocks'] }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Work Name</th>
                <th>Collection</th>
                <th>Material</th>
                <th class="text-right">Price</th>
                <th class="text-right">Stock</th>
            </tr>
        </thead>
        <tbody>
            @forelse($works as $index => $work)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $work->name }}</td>
                    <td>{{ $work->collection?->name ?? 'Unassigned' }}</td>
                    <td>{{ $work->material ?? '—' }}</td>
                    <td class="text-right">${{ number_format($work->price, 2) }}</td>
                    <td class="text-right">{{ $work->stock }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 20px; color: #666;">
                        No crochet works found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>Generated on {{ now()->format('F j, Y \a\t g:i A') }}</p>
    </div>
</body>
</html>

