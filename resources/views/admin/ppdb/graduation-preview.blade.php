<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pratinjau Kelulusan — {{ $result['name'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/graduation.css') }}?v={{ @filemtime(public_path('css/graduation.css')) }}">
</head>
<body style="margin:0;background:#0b1b33;font-family:'Plus Jakarta Sans',system-ui,sans-serif;text-align:center;">
    <button type="button" class="grad-btn" data-grad-replay>Tampilkan pratinjau</button>
    @include('ppdb.partials.graduation-popup', ['result' => $result, 'autoOpen' => true, 'seenUrl' => null])
    <script src="{{ asset('js/graduation.js') }}?v={{ @filemtime(public_path('js/graduation.js')) }}"></script>
</body>
</html>
