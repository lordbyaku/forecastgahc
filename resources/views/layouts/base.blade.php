<!DOCTYPE html>
<html data-theme="{{ \App\Models\Setting::theme() }}" lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' — ' : '' }}Forecast Sales Grand Artos</title>
    {{-- Font utama dimuat paling awal supaya huruf tidak berkedip saat halaman dibuka. --}}
    <link rel="preload" as="font" type="font/woff2" crossorigin
          href="{{ Vite::asset('node_modules/@fontsource-variable/plus-jakarta-sans/files/plus-jakarta-sans-latin-wght-normal.woff2') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-ground font-sans text-ink antialiased">
    @yield('body')
</body>
</html>
