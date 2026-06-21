<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'OpsCenter')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div class="flex min-h-screen">
        <aside class="hidden w-64 shrink-0 bg-slate-900 text-slate-100 lg:block">
            <div class="border-b border-slate-800 px-6 py-5">
                <a href="{{ route('dashboard') }}" class="text-lg font-semibold tracking-tight">OpsCenter</a>
                <p class="mt-1 text-xs text-slate-400">Incident Operations Platform</p>
            </div>
            <nav class="space-y-1 px-4 py-4 text-sm">
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }} block rounded-lg px-3 py-2">Dashboard</a>
                <a href="{{ route('incidents.index') }}" class="{{ request()->routeIs('incidents.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }} block rounded-lg px-3 py-2">Incidents</a>
                <a href="{{ route('projects.index') }}" class="{{ request()->routeIs('projects.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }} block rounded-lg px-3 py-2">Projects</a>
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="border-b border-slate-200 bg-white">
                <div class="flex items-center justify-between px-4 py-4 sm:px-6">
                    <div>
                        <h1 class="text-xl font-semibold">@yield('heading', 'OpsCenter')</h1>
                        @hasSection('subheading')
                            <p class="text-sm text-slate-500">@yield('subheading')</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="hidden text-sm text-slate-600 sm:inline">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">Logout</button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6">
                @if (session('success'))
                    <x-alert type="success" :message="session('success')" />
                @endif

                @if (session('raw_api_key'))
                    <x-alert type="warning" message="Copy your API key now. It will not be shown again.">
                        <code class="mt-2 block break-all rounded bg-slate-900 px-3 py-2 text-xs text-emerald-300">{{ session('raw_api_key') }}</code>
                    </x-alert>
                @endif

                @if ($errors->any())
                    <x-alert type="error" message="Please fix the errors below." />
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
