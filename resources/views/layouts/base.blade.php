<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' — ' : '' }}Forecast Sales Grand Artos</title>
    <script>(() => { const t = localStorage.getItem('theme'); document.documentElement.dataset.theme = ['glass', 'glass-solid', 'classic'].includes(t) ? t : 'glass'; })();</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-ground font-sans text-ink antialiased">
    @yield('body')
</body>
</html>
