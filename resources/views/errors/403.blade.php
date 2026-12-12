<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('errors.forbidden.title') }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 text-slate-900 antialiased">
    <main class="rounded-lg bg-white p-8 text-center shadow-sm">
        <h1 class="text-xl font-semibold" data-testid="forbidden">{{ __('errors.forbidden.title') }}</h1>
        <p class="mt-2 text-slate-700">{{ __('errors.forbidden.body') }}</p>
        <p class="mt-6"><a href="{{ url('/karne') }}" class="font-medium text-blue-800 underline">{{ __('errors.forbidden.back') }}</a></p>
    </main>
</body>
</html>
