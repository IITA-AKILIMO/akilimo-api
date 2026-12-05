<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Phone test results</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;margin:24px;color:#1d2a22}h1{color:#1f7a4d}
        table{border-collapse:collapse;width:100%;max-width:980px}th,td{border:1px solid #d9e2dc;padding:8px;text-align:left;font-size:14px}
        th{background:#1f7a4d;color:#fff}.f{color:#9c0006;font-weight:bold}.p{color:#006100;font-weight:bold}a{color:#1f7a4d}
    </style>
</head>
<body>
<h1>Phone test results</h1>
<p><a href="{{ url('/admin') }}">Back to the admin</a>. Testers fill in the checklist at <a href="{{ route('phone-test.show') }}">{{ route('phone-test.show') }}</a>.</p>
@if ($runs->isEmpty())
    <p>No one has started the test yet.</p>
@else
    <table>
        <tr><th>Tester</th><th>Phone</th><th>Android</th><th>App version</th><th>Date</th><th>Passed</th><th>Failed</th><th>Pictures</th><th>Last saved</th></tr>
        @foreach ($runs as $row)
            @php($r = $row['run'])
            <tr>
                <td><a href="{{ route('admin.phone-tests.show', $r->id) }}">{{ $r->tester_name ?: 'No name' }}</a></td>
                <td>{{ $r->phone_model }}</td>
                <td>{{ $r->android_version }}</td>
                <td>{{ $r->app_version }}</td>
                <td>{{ $r->tested_on?->toDateString() }}</td>
                <td class="p">{{ $row['passed'] }}</td>
                <td class="f">{{ $row['failed'] }}</td>
                <td>{{ $r->screenshots_count }}</td>
                <td>{{ $r->updated_at?->toDateTimeString() }}</td>
            </tr>
        @endforeach
    </table>
@endif
</body>
</html>
