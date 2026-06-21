<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - OpsCenter</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100">
    <div class="flex min-h-screen items-center justify-center px-4">
        <div class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900 p-8 shadow-2xl">
            <div class="mb-8 text-center">
                <h1 class="text-2xl font-semibold">OpsCenter</h1>
                <p class="mt-2 text-sm text-slate-400">Sign in to manage incidents</p>
            </div>

            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf

                <x-form-input label="Email" name="email" type="email" required class="bg-slate-950 text-white" />

                <x-form-input label="Password" name="password" type="password" required class="bg-slate-950 text-white" />

                <label class="flex items-center gap-2 text-sm text-slate-300">
                    <input type="checkbox" name="remember" class="rounded border-slate-600 bg-slate-950">
                    Remember me
                </label>

                @error('email')
                    <p class="text-sm text-red-400">{{ $message }}</p>
                @enderror

                <button type="submit" class="w-full rounded-lg bg-white px-4 py-2.5 text-sm font-medium text-slate-900 hover:bg-slate-200">
                    Sign in
                </button>
            </form>
        </div>
    </div>
</body>
</html>
