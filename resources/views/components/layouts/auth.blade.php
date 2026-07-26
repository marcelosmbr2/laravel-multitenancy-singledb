@props([
    'title' => null,
    'heading' => null,
    'description' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ? $title.' - '.config('app.name') : config('app.name') }}</title>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-base-200 antialiased">
        <div class="grid min-h-screen place-items-center p-6">
            <div class="w-full max-w-sm">
                <a href="{{ url('/') }}" class="mb-6 flex justify-center text-xl font-semibold">
                    {{ config('app.name') }}
                </a>

                <div class="card bg-base-100 shadow-sm">
                    <div class="card-body">
                        @if ($heading)
                            <h1 class="card-title">{{ $heading }}</h1>
                        @endif

                        @if ($description)
                            <p class="text-base-content/60 text-sm">{{ $description }}</p>
                        @endif

                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
