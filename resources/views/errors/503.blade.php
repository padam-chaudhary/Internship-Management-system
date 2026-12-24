<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>503 - Service unavailable</title>
    <style>
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f8fafc;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;color:#0f172a}
        .card{max-width:28rem;padding:2.5rem;text-align:center}
        .code{font-size:4rem;font-weight:800;color:#2563eb;margin:0}
        h1{font-size:1.25rem;margin:.5rem 0}
        p{color:#64748b;line-height:1.5}
        a{display:inline-block;margin-top:1rem;padding:.6rem 1.2rem;background:#2563eb;color:#fff;border-radius:.5rem;text-decoration:none;font-weight:600}
    </style>
</head>
<body>
    @php
        $custom = isset($exception) ? $exception->getMessage() : '';
        $generic = ['', 'This action is unauthorized.', 'Not Found', 'Forbidden'];
        $message = in_array($custom, $generic, true) ? "The service is temporarily unavailable. Please try again shortly." : $custom;
    @endphp
    <div class="card">
        <p class="code">503</p>
        <h1>Service unavailable</h1>
        <p>{{ $message }}</p>
        <a href="{{ url('/dashboard') }}">Back to dashboard</a>
    </div>
</body>
</html>
