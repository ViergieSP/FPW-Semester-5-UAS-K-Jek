<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'K-JEK UNSIKA') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap"
        rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 font-sans text-slate-900 antialiased" style="font-family: 'Plus Jakarta Sans', sans-serif;">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-8">
        <a href="{{ url('/') }}" class="flex items-center gap-2.5">
            <div
                class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-900 text-lg font-extrabold text-amber-400 shadow-sm">
                K
            </div>
            <div class="flex items-center gap-1.5">
                <span class="text-2xl font-extrabold tracking-tight text-blue-950">K-JEK</span>
                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">UNSIKA</span>
            </div>
        </a>

        <div
            class="mt-6 w-full overflow-hidden rounded-2xl border border-slate-200 bg-white px-6 py-6 shadow-sm sm:max-w-md">
            {{ $slot }}
        </div>
    </div>
</body>

</html>