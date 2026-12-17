<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $item->name }} injection log</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ccc; padding: 5px; text-align: left; }
    </style>
</head>
<body>
    <h2>{{ $item->name }} — Injection log</h2>
    <table>
        <thead>
            <tr>
                <th>Given at</th><th>Pet</th><th>Species</th><th>Owner</th><th>Dose</th><th>Batch</th><th>Given by</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row['given_at'] }}</td>
                    <td>{{ $row['pet_name'] }}</td>
                    <td>{{ $row['species'] }}</td>
                    <td>{{ $row['owner_name'] }}</td>
                    <td>{{ $row['dose'] }}</td>
                    <td>{{ $row['batch_lot_number'] }}</td>
                    <td>{{ $row['given_by'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
