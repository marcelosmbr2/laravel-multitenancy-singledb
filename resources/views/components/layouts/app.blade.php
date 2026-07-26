@props([
    'title' => null,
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
        <div class="navbar bg-base-100 shadow-sm">
            <div class="navbar-start">
                <a href="{{ route('dashboard') }}" class="btn btn-ghost text-lg">
                    {{ config('app.name') }}
                </a>
            </div>

            <div class="navbar-end gap-3">
                @auth
                    <div class="hidden text-right text-sm sm:block">
                        <div class="font-medium">{{ auth()->user()->name }}</div>

                        <div class="text-base-content/60">
                            {{ auth()->user()->role->label() }}
                            @if ($tenant = App\Models\Company::current())
                                &middot; {{ $tenant->name }}
                            @endif
                        </div>
                    </div>
                @endauth

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button type="submit" class="btn btn-ghost">Log out</button>
                </form>
            </div>
        </div>

        <main class="mx-auto max-w-6xl p-6">
            {{ $slot }}
        </main>
    </body>
</html>
