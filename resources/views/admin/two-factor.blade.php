<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Enter your code | {{ $site['brand_name'] }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-brand-navy grid place-items-center p-4">
    <main class="w-full max-w-sm bg-white rounded-2xl shadow-card p-7 border-t-8 border-brand-gold">
        <h1 class="text-2xl">Enter your code</h1>
        <p class="text-ink-soft mt-1">Open your authenticator app and type the 6-digit code. Lost your phone? Type one of your recovery codes.</p>
        <form method="POST" action="{{ route('admin.login.code.submit') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="code" class="field-label">Code</label>
                <input id="code" name="code" required autofocus autocomplete="one-time-code" maxlength="20" class="field-input">
            </div>
            @error('code')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            <button class="btn btn-primary w-full" type="submit">Verify</button>
        </form>
        <p class="mt-4 text-sm"><a class="underline" href="{{ route('admin.login') }}">Back to sign in</a></p>
    </main>
</body>
</html>
