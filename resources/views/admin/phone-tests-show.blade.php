<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Phone test: {{ $run->tester_name ?: 'No name' }}</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;margin:24px;color:#1d2a22;max-width:900px}h1{color:#1f7a4d}
        .card{border:1px solid #d9e2dc;border-radius:10px;padding:12px;margin:10px 0}.l{font-size:12px;color:#5b6b61}
        img{width:140px;height:140px;object-fit:cover;border-radius:8px;border:1px solid #d9e2dc;margin:4px 6px 0 0}a{color:#1f7a4d}
    </style>
</head>
<body>
<p><a href="{{ route('admin.phone-tests.index') }}">All results</a></p>
<h1>{{ $run->tester_name ?: 'No name' }}</h1>
<p>{{ $run->phone_model }} &middot; Android {{ $run->android_version }} &middot; app {{ $run->app_version }} &middot; {{ $run->tested_on?->toDateString() }}</p>
<h2>What failed ({{ count($failed) }})</h2>
@forelse ($failed as $f)
    <div class="card">
        <div class="l">{{ $f['country'] }} &middot; {{ $f['language'] }} &middot; {{ $f['check']['section'] }}</div>
        <b>{{ $f['check']['todo'] }}</b>
        <div class="l">Should see: {{ $f['check']['see'] }}</div>
        @if ($f['note'])
            <p>{{ $f['note'] }}</p>
        @endif
        @foreach ($f['shots'] as $s)
            <a href="{{ route('admin.phone-tests.image', [$run->id, $s->id]) }}"><img src="{{ route('admin.phone-tests.image', [$run->id, $s->id]) }}" alt="Screenshot"></a>
        @endforeach
    </div>
@empty
    <p>Nothing failed so far.</p>
@endforelse
</body>
</html>
