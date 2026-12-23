<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">

    <title>{{ $title }}</title>

    <style>
        @page {
            margin: 25px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #333;
        }

        h2 {
            text-align: center;
            color: #172033;
            margin-bottom: 5px;
        }

        .date {
            text-align: right;
            margin-bottom: 12px;
            font-size: 8px;
            color: #666;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #ccc;
            padding: 5px;
            text-align: left;
            vertical-align: top;
            word-wrap: break-word;
        }

        th {
            background-color: #172033;
            color: #fff;
            font-weight: bold;
        }

        tr:nth-child(even) {
            background-color: #f5f6f8;
        }
    </style>
</head>

<body>

    <h2>{{ $title }}</h2>

    <div class="date">
        Generated: {{ now()->format('d-m-Y h:i A') }}
    </div>

    <table>
        <thead>
            <tr>
                @foreach($headings as $heading)
                    <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>

        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headings) }}">
                        No records found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>
