<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="flex min-h-screen">
        <nav aria-label="{{ __('scorecard.nav_label') }}" class="w-56 shrink-0 bg-slate-900 px-4 py-6 text-slate-100">
            <p class="mb-8 font-bold tracking-wide">ŞİRKET <span class="text-blue-400">KARNESİ</span></p>
            <ul data-testid="main-nav">
                @foreach (['scorecard' => __('scorecard.title'), 'quotes.index' => __('quotes.nav')] as $route => $label)
                    @php($current = request()->routeIs($route === 'quotes.index' ? 'quotes.*' : $route))
                    <li class="mb-1"><a href="{{ route($route) }}" @if ($current) aria-current="page" @endif
                        class="block rounded px-3 py-2 font-medium {{ $current ? 'bg-blue-700' : 'hover:bg-slate-800' }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
        <div class="flex-1">
            {{ $slot }}
        </div>
    </div>
</body>
</html>
